<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserWallet;
use App\Models\Transaction;
use App\Models\Escrow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;

#[Group('commission')]
#[Group('atomic')]
#[Group('business-logic')]
class CommissionAndAtomicTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_commission_calculation_is_exactly_1_5_percent()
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

        $this->actingAs($sender, 'sanctum');

        $transferAmount = 100.00;
        $expectedCommission = round($transferAmount * 0.015, 2); // 1.5% = 1.50
        $expectedTotal = $transferAmount + $expectedCommission; // 101.50

        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => $transferAmount
        ]);

        $response->assertStatus(202);

        // Verify commission calculation in database
        $transaction = Transaction::where('sender_wallet_id', $senderWallet->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals($transferAmount, $transaction->amount);
        $this->assertEquals($expectedCommission, $transaction->commission_amount);
        $this->assertEquals($expectedTotal, $transaction->total_amount);

        // Verify sender was debited the total amount (including commission)
        $senderWallet->refresh();
        $this->assertEquals(10000.00 - $expectedTotal, $senderWallet->balance);
    }

    public function test_transaction_is_atomic_on_success()
    {
        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 1000.00,
            'currency' => 'AED'
        ]);

        $receiver = User::factory()->create();
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 500.00,
            'currency' => 'AED'
        ]);

        $this->actingAs($sender, 'sanctum');

        $transferAmount = 100.00;
        $initialSenderBalance = $senderWallet->balance;
        $initialReceiverBalance = $receiverWallet->balance;

        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => $transferAmount
        ]);

        $response->assertStatus(202);

        // Verify all atomic operations completed
        $transaction = Transaction::where('sender_wallet_id', $senderWallet->id)->first();
        $this->assertNotNull($transaction, 'Transaction record should be created');

        $escrow = Escrow::where('transaction_id', $transaction->id)->first();
        $this->assertNotNull($escrow, 'Escrow record should be created');

        // Verify sender balance was debited
        $senderWallet->refresh();
        $expectedDeduction = $transferAmount + ($transferAmount * 0.015);
        $this->assertEquals($initialSenderBalance - $expectedDeduction, $senderWallet->balance);

        // Verify escrow amount matches total deduction
        $this->assertEquals($expectedDeduction, $escrow->amount);
        // In sync testing environment, job processes immediately so escrow is released
        $this->assertEquals('released', $escrow->status);
    }

    public function test_transaction_rollback_on_failure()
    {
        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 50.00, // Insufficient for 100 + commission
            'currency' => 'AED'
        ]);

        $receiver = User::factory()->create();
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        $this->actingAs($sender, 'sanctum');

        $initialSenderBalance = $senderWallet->balance;
        $initialReceiverBalance = $receiverWallet->balance;

        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 100.00
        ]);

        $response->assertStatus(422); // Insufficient balance

        // Verify no changes occurred (atomic rollback)
        $senderWallet->refresh();
        $receiverWallet->refresh();

        $this->assertEquals($initialSenderBalance, $senderWallet->balance, 'Sender balance should be unchanged');
        $this->assertEquals($initialReceiverBalance, $receiverWallet->balance, 'Receiver balance should be unchanged');

        // Verify no transaction or escrow records were created
        $transactionCount = Transaction::where('sender_wallet_id', $senderWallet->id)->count();
        $this->assertEquals(0, $transactionCount, 'No transaction should be created on failure');

        $escrowCount = Escrow::count();
        $this->assertEquals(0, $escrowCount, 'No escrow should be created on failure');
    }

    public function test_commission_precision_with_various_amounts()
    {
        $testCases = [
            ['amount' => 1.00, 'expected_commission' => 0.02], // 1.5% of 1.00 = 0.015 → 0.02
            ['amount' => 10.00, 'expected_commission' => 0.15], // 1.5% of 10.00 = 0.15
            ['amount' => 33.33, 'expected_commission' => 0.50], // 1.5% of 33.33 = 0.49995 → 0.50
            ['amount' => 100.00, 'expected_commission' => 1.50], // 1.5% of 100.00 = 1.50
            ['amount' => 1000.00, 'expected_commission' => 15.00], // 1.5% of 1000.00 = 15.00
        ];

        foreach ($testCases as $case) {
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

            $this->actingAs($sender, 'sanctum');

            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => $case['amount']
            ]);

            $response->assertStatus(202);

            $transaction = Transaction::where('sender_wallet_id', $senderWallet->id)->first();
            $this->assertEquals(
                $case['expected_commission'],
                $transaction->commission_amount,
                "Commission for amount {$case['amount']} should be {$case['expected_commission']}"
            );

            // Clean up for next iteration
            Transaction::truncate();
            Escrow::truncate();
            UserWallet::truncate();
            User::truncate();
        }
    }
}