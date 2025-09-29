<?php

namespace App\Http\Controllers;

use App\Events\TransferCompleted;
use App\Http\Requests\AllTransactionsRequest;
use App\Http\Requests\MakePaymentRequest;
use App\Http\Requests\VerifyWalletRequest;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\WalletAccountResource;
use App\Jobs\ProcessTransactionJob;
use App\Models\Escrow;
use App\Models\Transaction;
use App\Models\UserWallet;
use App\Traits\TransactionTrait;
use App\Traits\WalletTrait;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionController extends Controller
{
    use TransactionTrait, WalletTrait;

    /**
     * Display a listing of the transactions for authenticated user
     */
    public function index(AllTransactionsRequest $request)
    {
        // Get authenticated user
        $user = auth()->user();
        
        // get request content
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);
        $orderBy = $request->input('order_by', 'created_at');
        $orderDirection = $request->input('order_direction', 'desc');
        $searchText = $request->input('search_text');

        // Get user's wallet
        $userWallet = UserWallet::where('user_id', $user->id)->first();
        
        if (!$userWallet) {
            return response()->json([
                'message' => 'Wallet not found for user',
                'data' => ['data' => [], 'meta' => []]
            ], 404);
        }

        // define cache key for caching
        $searchHash = $searchText ? md5($searchText) : 'no-search';
        $cacheKey = "transactions:user:{$user->id}:page:$page:per_page:$perPage:order:$orderBy-$orderDirection:search:$searchHash";

        $transactions = Cache::tags(['transactions'])->remember($cacheKey, now()->addMinutes(3), function () use ($userWallet, $orderBy, $orderDirection, $perPage, $searchText) {
            // Sent transactions: Show ALL statuses for sender
            $sentQuery = Transaction::with(['senderWallet.user', 'receiverWallet.user'])
                ->where('sender_wallet_id', $userWallet->id);
            
            // Received transactions: Show ONLY successful transactions for recipient
            $receivedQuery = Transaction::with(['senderWallet.user', 'receiverWallet.user'])
                ->where('receiver_wallet_id', $userWallet->id)
                ->where('status', 'successful');

            // Apply search to both queries if provided
            if ($searchText) {
                $searchCondition = function ($q) use ($searchText) {
                    $q->where('description', 'ILIKE', "%{$searchText}%")
                      ->orWhere('amount', 'ILIKE', "%{$searchText}%")
                      ->orWhere('status', 'ILIKE', "%{$searchText}%")
                      ->orWhereHas('senderWallet.user', function ($userQuery) use ($searchText) {
                          $userQuery->where('name', 'ILIKE', "%{$searchText}%")
                                   ->orWhere('email', 'ILIKE', "%{$searchText}%");
                      })
                      ->orWhereHas('receiverWallet.user', function ($userQuery) use ($searchText) {
                          $userQuery->where('name', 'ILIKE', "%{$searchText}%")
                                   ->orWhere('email', 'ILIKE', "%{$searchText}%");
                      });
                };
                
                $sentQuery->where($searchCondition);
                $receivedQuery->where($searchCondition);
            }

            // Combine queries using UNION and apply ordering/pagination
            $query = $sentQuery->union($receivedQuery);
            
            return $query->orderBy($orderBy, $orderDirection)
                ->paginate($perPage);
        });

        return response()->json([
            'message' => 'Success',
            'data' => TransactionResource::collection($transactions)->response()->getData(true)
        ], 200);
    }

    /**
     * Make a payment/transfer
     */
    public function makePayment(MakePaymentRequest $request)
    {
        // Get authenticated user
        $user = auth()->user();
        
        // Get sender wallet by authenticated user ID
        $senderWallet = $this->getUserWallet($user->id);
        if (!$senderWallet) {
            return response()->json([
                'message' => 'Sender wallet not found'
            ], 404);
        }

        // Get receiver wallet by account number
        $receiverWallet = $this->getUserWalletByAccount($request->wallet_account_number);
        if (!$receiverWallet) {
            return response()->json([
                'message' => 'Receiver wallet not found'
            ], 404);
        }

        // Prevent self-transfer
        if ($senderWallet->id === $receiverWallet->id) {
            return response()->json([
                'message' => 'Cannot transfer to your own account',
                'errors' => [
                    'wallet_account_number' => ['Cannot transfer to your own account.']
                ]
            ], 422);
        }

        $amount = $request->amount;
        $commissionAmount = $this->calculateCommission($amount);
        $totalAmount = $this->calculateTotalAmount($amount);

        // Check if sender has sufficient balance
        if (!$this->hasSufficientBalance($senderWallet, $totalAmount)) {
            return response()->json([
                'message' => 'Insufficient balance',
                'errors' => [
                    'amount' => ['Insufficient balance for this transaction.']
                ]
            ], 422);
        }

        // Process transaction with escrow using optimistic concurrency control
        $transaction = DB::transaction(function () use ($senderWallet, $receiverWallet, $amount, $commissionAmount, $totalAmount) {
            // Lock sender wallet for update to prevent concurrent modifications
            $lockedSenderWallet = UserWallet::where('id', $senderWallet->id)
                ->lockForUpdate()
                ->first();

            // Double-check balance after acquiring lock
            if (!$this->hasSufficientBalance($lockedSenderWallet, $totalAmount)) {
                throw new \Exception('Insufficient balance after lock verification');
            }

            // Create transaction record
            $transaction = Transaction::create([
                'sender_wallet_id' => $senderWallet->id,
                'receiver_wallet_id' => $receiverWallet->id,
                'amount' => $amount,
                'commission_amount' => $commissionAmount,
                'total_amount' => $totalAmount,
                'status' => 'pending',
                'description' => 'Transfer',
            ]);

            // Create escrow for the total amount
            Escrow::create([
                'transaction_id' => $transaction->id,
                'amount' => $totalAmount,
                'status' => 'held',
            ]);

            // Deduct total amount from sender using atomic operation
            try {
                $this->debitWallet($lockedSenderWallet, $totalAmount);
            } catch (\Exception $e) {
                // If debit fails, mark transaction as failed
                $transaction->update(['status' => 'failed']);
                throw $e;
            }

            // Queue transaction for async processing
            ProcessTransactionJob::dispatch($transaction);

            return $transaction;
        }, 3); // Retry up to 3 times on deadlock

        return response()->json([
            'message' => 'Payment initiated successfully and is being processed',
            'data' => [
                'transaction_id' => $transaction->id,
                'amount' => $amount,
                'commission' => $commissionAmount,
                'total' => $totalAmount,
                'status' => 'pending',
                'receiver' => new WalletAccountResource($receiverWallet),
            ]
        ], 202); // 202 Accepted - processing async
    }

    /**
     * Verify wallet account number
     */
    public function verifyWalletAccount(VerifyWalletRequest $request)
    {
        $accountNumber = $request->account_number;
        
        // Check cache first
        $cacheKey = "wallet:account:{$accountNumber}";
        $wallet = Cache::tags(['transactions'])->remember($cacheKey, now()->addMinutes(5), function () use ($accountNumber) {
            return UserWallet::where('account_number', $accountNumber)
                ->with('user')
                ->first();
        });

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet account not found',
                'errors' => [
                    'account_number' => ['The provided account number does not exist.']
                ]
            ], 404);
        }

        return response()->json([
            'message' => 'Account verified successfully',
            'data' => new WalletAccountResource($wallet)
        ], 200);
    }

    /**
     * Test broadcast functionality
     */
    public function testBroadcast()
    {
        $testTransfer = [
            'id' => 'test_txn_' . time(),
            'sender_id' => 1,
            'receiver_id' => 2,
            'amount' => 250.00,
            'description' => 'Test transfer broadcast',
            'status' => 'successful',
            'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(),
        ];

        try {
            Log::info('Broadcasting test transfer', [
                'transfer' => $testTransfer,
                'broadcast_driver' => config('broadcasting.default'),
                'pusher_app_id' => config('broadcasting.connections.pusher.app_id'),
                'pusher_cluster' => config('broadcasting.connections.pusher.options.cluster'),
            ]);

            // Use Laravel's broadcast helper
            broadcast(new TransferCompleted(
                $testTransfer,
                $testTransfer['sender_id'],
                $testTransfer['receiver_id']
            ));

            Log::info('Broadcast dispatched successfully');

            return response()->json([
                'success' => true,
                'message' => 'Test broadcast sent successfully',
                'transfer' => $testTransfer,
                'channels' => [
                    'user.1',
                    'user.2'
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Broadcast failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Broadcast failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
