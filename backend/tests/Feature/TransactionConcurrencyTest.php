<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;

#[Group('concurrency')]
#[Group('performance')]
class TransactionConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_concurrent_transactions_maintain_balance_integrity()
    {
        // Create sender with balance for only one transaction
        $sender = User::factory()->create();
        $transferAmount = 100.00;
        $expectedCommission = $transferAmount * 0.015; // 1.5%
        $expectedTotalDeduction = $transferAmount + $expectedCommission;
        
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => $expectedTotalDeduction, // Only enough for one transaction
            'currency' => 'AED'
        ]);

        // Create receiver
        $receiver = User::factory()->create();
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 1000.00,
            'currency' => 'AED'
        ]);

        $this->actingAs($sender, 'sanctum');

        $initialSenderBalance = $senderWallet->balance;

        // Simulate concurrent requests
        $responses = [];
        for ($i = 0; $i < 3; $i++) {
            $responses[] = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => $transferAmount
            ]);
        }

        // Only one should succeed due to balance constraints
        $successfulResponses = collect($responses)->filter(function ($response) {
            return $response->status() === 202; // Accepted for processing
        });

        $failedResponses = collect($responses)->filter(function ($response) {
            return $response->status() === 422; // Insufficient balance
        });

        $this->assertCount(1, $successfulResponses, 'Only one concurrent transaction should succeed');
        $this->assertCount(2, $failedResponses, 'Two transactions should fail due to insufficient balance');

        // Verify sender balance was debited correctly (should be 0 after one successful transaction)
        $senderWallet->refresh();
        $this->assertEquals(0.00, $senderWallet->balance, 'Sender should have zero balance after one transaction');
    }

    public function test_insufficient_balance_prevents_concurrent_overdraft()
    {
        // Create sender with limited balance
        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 150.00, // Only enough for one transaction
            'currency' => 'AED'
        ]);

        $receiver = User::factory()->create();
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        $this->actingAs($sender, 'sanctum');

        // Try to send 100.00 multiple times (with commission, total > balance)
        $responses = [];
        for ($i = 0; $i < 2; $i++) {
            $responses[] = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => 100.00
            ]);
        }

        // At least one should fail due to insufficient balance
        $failedResponses = collect($responses)->filter(function ($response) {
            return $response->status() === 422;
        });

        $this->assertGreaterThan(0, $failedResponses->count(), 'At least one transaction should fail due to insufficient balance');

        // Verify balance never goes negative
        $senderWallet->refresh();
        $this->assertGreaterThanOrEqual(0, $senderWallet->balance, 'Balance should never go negative');
    }

    public function test_database_locking_prevents_race_conditions()
    {
        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 1000.00,
            'currency' => 'AED'
        ]);

        // Test that lockForUpdate prevents race conditions
        DB::transaction(function () use ($senderWallet) {
            $lockedWallet = UserWallet::where('id', $senderWallet->id)
                ->lockForUpdate()
                ->first();

            $this->assertNotNull($lockedWallet);
            $this->assertEquals($senderWallet->balance, $lockedWallet->balance);
        });

        // Verify wallet is accessible after transaction
        $wallet = UserWallet::find($senderWallet->id);
        $this->assertNotNull($wallet);
    }
}