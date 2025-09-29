<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserWallet;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Group;

#[Group('visibility')]
#[Group('business-logic')]
class TransactionVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sender_sees_all_transaction_statuses()
    {
        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        $receiver = User::factory()->create();
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        // Create transactions with different statuses
        $pendingTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 100.00,
            'commission_amount' => 1.50,
            'total_amount' => 101.50,
            'status' => 'pending'
        ]);

        $successfulTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 200.00,
            'commission_amount' => 3.00,
            'total_amount' => 203.00,
            'status' => 'successful'
        ]);

        $failedTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 300.00,
            'commission_amount' => 4.50,
            'total_amount' => 304.50,
            'status' => 'failed'
        ]);

        $this->actingAs($sender, 'sanctum');

        $response = $this->getJson('/api/transactions');
        $response->assertStatus(200);

        $transactions = $response->json('data.data');

        // Sender should see ALL transactions regardless of status
        $this->assertCount(3, $transactions, 'Sender should see all transactions');

        $statuses = collect($transactions)->pluck('status')->toArray();
        $this->assertContains('pending', $statuses);
        $this->assertContains('successful', $statuses);
        $this->assertContains('failed', $statuses);
    }

    public function test_recipient_sees_only_successful_transactions()
    {
        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        $receiver = User::factory()->create();
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        // Create transactions with different statuses
        $pendingTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 100.00,
            'commission_amount' => 1.50,
            'total_amount' => 101.50,
            'status' => 'pending'
        ]);

        $successfulTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 200.00,
            'commission_amount' => 3.00,
            'total_amount' => 203.00,
            'status' => 'successful'
        ]);

        $failedTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 300.00,
            'commission_amount' => 4.50,
            'total_amount' => 304.50,
            'status' => 'failed'
        ]);

        $this->actingAs($receiver, 'sanctum');

        $response = $this->getJson('/api/transactions');
        $response->assertStatus(200);

        $transactions = $response->json('data.data');

        // Recipient should see ONLY successful transactions
        $this->assertCount(1, $transactions, 'Recipient should see only successful transactions');

        $transaction = $transactions[0];
        $this->assertEquals('successful', $transaction['status']);
        $this->assertEquals(200.00, $transaction['amount']);
    }

    public function test_mixed_sent_and_received_transactions_visibility()
    {
        $userA = User::factory()->create();
        $walletA = UserWallet::factory()->create([
            'user_id' => $userA->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        $userB = User::factory()->create();
        $walletB = UserWallet::factory()->create([
            'user_id' => $userB->id,
            'balance' => 5000.00,
            'currency' => 'AED'
        ]);

        // A sends to B (pending) - A should see, B should NOT see
        $sentPending = Transaction::factory()->create([
            'sender_wallet_id' => $walletA->id,
            'receiver_wallet_id' => $walletB->id,
            'amount' => 100.00,
            'status' => 'pending'
        ]);

        // A sends to B (successful) - Both should see
        $sentSuccessful = Transaction::factory()->create([
            'sender_wallet_id' => $walletA->id,
            'receiver_wallet_id' => $walletB->id,
            'amount' => 200.00,
            'status' => 'successful'
        ]);

        // B sends to A (failed) - B should see, A should NOT see
        $receivedFailed = Transaction::factory()->create([
            'sender_wallet_id' => $walletB->id,
            'receiver_wallet_id' => $walletA->id,
            'amount' => 150.00,
            'status' => 'failed'
        ]);

        // B sends to A (successful) - Both should see
        $receivedSuccessful = Transaction::factory()->create([
            'sender_wallet_id' => $walletB->id,
            'receiver_wallet_id' => $walletA->id,
            'amount' => 250.00,
            'status' => 'successful'
        ]);

        // Test User A's view
        $this->actingAs($userA, 'sanctum');
        $responseA = $this->getJson('/api/transactions');
        $responseA->assertStatus(200);
        $transactionsA = $responseA->json('data.data');

        // A should see: sentPending, sentSuccessful, receivedSuccessful (not receivedFailed)
        $this->assertCount(3, $transactionsA, 'User A should see 3 transactions');

        $amountsA = collect($transactionsA)->pluck('amount')->sort()->values()->toArray();
        $expectedAmountsA = [100.00, 200.00, 250.00]; // pending sent, successful sent, successful received
        $this->assertEquals($expectedAmountsA, $amountsA);

        // Test User B's view
        $this->actingAs($userB, 'sanctum');
        $responseB = $this->getJson('/api/transactions');
        $responseB->assertStatus(200);
        $transactionsB = $responseB->json('data.data');

        // B should see: sentSuccessful (as receiver), receivedFailed, receivedSuccessful (not sentPending)
        $this->assertCount(3, $transactionsB, 'User B should see 3 transactions');

        $amountsB = collect($transactionsB)->pluck('amount')->sort()->values()->toArray();
        $expectedAmountsB = [150.00, 200.00, 250.00]; // failed sent, successful received, successful sent
        $this->assertEquals($expectedAmountsB, $amountsB);
    }

    public function test_search_respects_visibility_rules()
    {
        $sender = User::factory()->create(['name' => 'John Sender']);
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        $receiver = User::factory()->create(['name' => 'Jane Receiver']);
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        // Create a pending transaction
        $pendingTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 100.00,
            'status' => 'pending',
            'description' => 'Test payment'
        ]);

        // Create a successful transaction
        $successfulTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 200.00,
            'status' => 'successful',
            'description' => 'Test payment'
        ]);

        // Sender searches - should find both
        $this->actingAs($sender, 'sanctum');
        $response = $this->getJson('/api/transactions?search_text=Test payment');
        $response->assertStatus(200);
        $transactions = $response->json('data.data');
        $this->assertCount(2, $transactions, 'Sender should find both transactions when searching');

        // Receiver searches - should find only successful
        $this->actingAs($receiver, 'sanctum');
        $response = $this->getJson('/api/transactions?search_text=Test payment');
        $response->assertStatus(200);
        $transactions = $response->json('data.data');
        $this->assertCount(1, $transactions, 'Receiver should find only successful transaction when searching');
        $this->assertEquals('successful', $transactions[0]['status']);
    }
}