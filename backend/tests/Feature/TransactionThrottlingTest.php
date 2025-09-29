<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Group;

#[Group('throttling')]
#[Group('security')]
#[Group('rate-limiting')]
class TransactionThrottlingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Clear rate limiter cache before each test
        $this->clearRateLimiters();
    }

    private function clearRateLimiters(): void
    {
        // Clear cache to reset rate limiters
        // This will clear all rate limiting data
        cache()->flush();
    }

    public function test_allows_transactions_within_rate_limits()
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

        // Should allow up to 5 transactions to same recipient
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => 10.00 + $i // Different amounts
            ]);

            $response->assertStatus(202);
        }
    }

    public function test_blocks_excessive_transactions_to_same_recipient()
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

        // Make 5 successful transactions (limit)
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => 10.00 + $i
            ]);
            $response->assertStatus(202);
        }

        // 6th transaction should be throttled
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 50.00
        ]);

        $response->assertStatus(429)
                ->assertJsonStructure([
                    'message',
                    'errors' => [
                        'wallet_account_number'
                    ],
                    'retry_after'
                ])
                ->assertJsonFragment([
                    'message' => 'Too many transactions to this recipient. Please try again later.'
                ]);
    }

    public function test_blocks_duplicate_amounts_to_same_recipient()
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

        $amount = 100.00;

        // Make 3 transactions with same amount (limit for same amount)
        for ($i = 0; $i < 3; $i++) {
            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => $amount
            ]);
            $response->assertStatus(202);
        }

        // 4th transaction with same amount should be throttled
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => $amount
        ]);

        $response->assertStatus(429)
                ->assertJsonStructure([
                    'message',
                    'errors' => [
                        'amount'
                    ],
                    'retry_after'
                ])
                ->assertJsonFragment([
                    'message' => 'Too many transactions of this amount to this recipient. Please try again later.'
                ]);
    }

    public function test_allows_same_amount_to_different_recipients()
    {
        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        // Create multiple receivers
        $receivers = [];
        for ($i = 0; $i < 5; $i++) {
            $receiver = User::factory()->create();
            $receivers[] = UserWallet::factory()->create([
                'user_id' => $receiver->id,
                'balance' => 0.00,
                'currency' => 'AED'
            ]);
        }

        $this->actingAs($sender, 'sanctum');

        $amount = 100.00;

        // Should allow same amount to different recipients
        foreach ($receivers as $receiverWallet) {
            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => $amount
            ]);
            $response->assertStatus(202);
        }
    }

    public function test_throttling_is_per_user()
    {
        // Create two senders
        $sender1 = User::factory()->create();
        $senderWallet1 = UserWallet::factory()->create([
            'user_id' => $sender1->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        $sender2 = User::factory()->create();
        $senderWallet2 = UserWallet::factory()->create([
            'user_id' => $sender2->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        // Create shared receiver
        $receiver = User::factory()->create();
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        // Sender 1 exhausts their limit
        $this->actingAs($sender1, 'sanctum');
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => 10.00 + $i
            ]);
            $response->assertStatus(202);
        }

        // Sender 1's next transaction should be throttled
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 50.00
        ]);
        $response->assertStatus(429);

        // Sender 2 should still be able to make transactions
        $this->actingAs($sender2, 'sanctum');
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 50.00
        ]);
        $response->assertStatus(202);
    }

    public function test_throttling_resets_after_time_window()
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

        // Exhaust the limit
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => 10.00 + $i
            ]);
            $response->assertStatus(202);
        }

        // Next transaction should be throttled
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 50.00
        ]);
        $response->assertStatus(429);

        // Simulate time passing by clearing rate limiter
        $this->clearRateLimiters();

        // Should now allow transactions again
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 60.00
        ]);
        $response->assertStatus(202);
    }

    public function test_mixed_throttling_scenarios()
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

        // Make 3 transactions with amount 100.00 (hits amount limit)
        for ($i = 0; $i < 3; $i++) {
            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => 100.00
            ]);
            $response->assertStatus(202);
        }

        // 4th transaction with same amount should be blocked by amount throttling
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 100.00
        ]);
        $response->assertStatus(429)
                ->assertJsonFragment(['amount' => ['Too many transactions of this amount to this recipient within the last minute.']]);

        // But different amount should still work (up to recipient limit)
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 200.00
        ]);
        $response->assertStatus(202);

        // One more with different amount
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 300.00
        ]);
        $response->assertStatus(202);

        // Now we've hit recipient limit (5 total), next should be blocked by recipient throttling
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 400.00
        ]);
        $response->assertStatus(429)
                ->assertJsonFragment(['wallet_account_number' => ['Too many transactions to this recipient within the last minute.']]);
    }

    public function test_throttling_does_not_affect_failed_transactions()
    {
        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 100.00, // Limited balance
            'currency' => 'AED'
        ]);

        $receiver = User::factory()->create();
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        $this->actingAs($sender, 'sanctum');

        // Try to make transactions that will fail due to insufficient balance
        // These should not count toward throttling limits
        for ($i = 0; $i < 10; $i++) {
            $response = $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => 200.00 // More than available balance
            ]);
            $response->assertStatus(422); // Should fail due to insufficient balance, not throttling
        }
    }

    public function test_throttling_includes_retry_after_header()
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

        // Exhaust the limit
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/transactions', [
                'wallet_account_number' => $receiverWallet->account_number,
                'amount' => 10.00 + $i
            ]);
        }

        // Next transaction should be throttled with retry_after
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => 50.00
        ]);

        $response->assertStatus(429);
        $responseData = $response->json();
        
        $this->assertArrayHasKey('retry_after', $responseData);
        $this->assertIsInt($responseData['retry_after']);
        $this->assertGreaterThan(0, $responseData['retry_after']);
        $this->assertLessThanOrEqual(60, $responseData['retry_after']);
    }
}