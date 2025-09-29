<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserWallet;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Group;

/**
 * Integration tests for the complete wallet system
 * Testing the full flow from API request to database and events
 */
#[Group('integration')]
#[Group('end-to-end')]
class WalletSystemIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_successful_transfer_flow()
    {
        Event::fake();

        // Setup users and wallets
        $sender = User::factory()->create(['name' => 'John Sender']);
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 1000.00,
            'currency' => 'AED'
        ]);

        $receiver = User::factory()->create(['name' => 'Jane Receiver']);
        $receiverWallet = UserWallet::factory()->create([
            'user_id' => $receiver->id,
            'balance' => 500.00,
            'currency' => 'AED'
        ]);

        $this->actingAs($sender, 'sanctum');

        $transferAmount = 100.00;
        $expectedCommission = 1.50; // 1.5%
        $expectedTotal = 101.50;

        // Step 1: Verify account
        $verifyResponse = $this->postJson('/api/transactions/verify-account', [
            'account_number' => $receiverWallet->account_number
        ]);

        $verifyResponse->assertStatus(200)
                      ->assertJsonFragment(['name' => 'Jane Receiver']);

        // Step 2: Make transfer
        $transferResponse = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet->account_number,
            'amount' => $transferAmount
        ]);

        $transferResponse->assertStatus(202)
                        ->assertJsonStructure([
                            'message',
                            'data' => [
                                'transaction_id',
                                'amount',
                                'commission',
                                'total',
                                'status',
                                'receiver'
                            ]
                        ]);

        // Step 3: Verify database state
        $transaction = Transaction::where('sender_wallet_id', $senderWallet->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals($transferAmount, $transaction->amount);
        $this->assertEquals($expectedCommission, $transaction->commission_amount);
        $this->assertEquals($expectedTotal, $transaction->total_amount);
        // In sync testing environment, job processes immediately so status is successful
        $this->assertEquals('successful', $transaction->status);

        // Step 4: Verify sender balance was debited
        $senderWallet->refresh();
        $this->assertEquals(1000.00 - $expectedTotal, $senderWallet->balance);

        // Step 5: Verify escrow was created and released (due to sync processing)
        $this->assertDatabaseHas('escrows', [
            'transaction_id' => $transaction->id,
            'amount' => $expectedTotal,
            'status' => 'released'
        ]);

        // Step 6: Test transaction visibility
        // Sender should see the transaction
        $senderResponse = $this->getJson('/api/transactions');
        $senderResponse->assertStatus(200);
        $senderTransactions = $senderResponse->json('data.data');
        $this->assertCount(1, $senderTransactions);

        // Step 7: Verify receiver can see the successful transaction
        // (In sync environment, transaction is already completed)
        $this->actingAs($receiver, 'sanctum');
        $receiverResponse = $this->getJson('/api/transactions');
        $receiverResponse->assertStatus(200);
        $receiverTransactions = $receiverResponse->json('data.data');
        $this->assertCount(1, $receiverTransactions);
        $this->assertEquals('successful', $receiverTransactions[0]['status']);
    }

    public function test_system_handles_edge_cases_properly()
    {
        $user = User::factory()->create();
        $wallet = UserWallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 100.00,
            'currency' => 'AED'
        ]);

        $this->actingAs($user, 'sanctum');

        // Test 1: Cannot transfer to non-existent account
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => '99999999',
            'amount' => 50.00
        ]);
        $response->assertStatus(422)
                ->assertJsonValidationErrors(['wallet_account_number']);

        // Test 2: Cannot transfer to own account
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $wallet->account_number,
            'amount' => 50.00
        ]);
        $response->assertStatus(422);

        // Test 3: Cannot transfer more than balance (including commission)
        $otherWallet = UserWallet::factory()->create();
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $otherWallet->account_number,
            'amount' => 99.00 // 99 + 1.485 commission = 100.485 > 100.00 balance
        ]);
        $response->assertStatus(422);

        // Test 4: Boundary case - exact balance minus commission
        $maxAmount = floor((100.00 / 1.015) * 100) / 100; // Max amount considering commission
        $response = $this->postJson('/api/transactions', [
            'wallet_account_number' => $otherWallet->account_number,
            'amount' => $maxAmount
        ]);
        $response->assertStatus(202);
    }

    public function test_search_functionality_works_across_large_dataset()
    {
        $user = User::factory()->create();
        $wallet = UserWallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        // Create multiple transactions with different descriptions
        $transactions = Transaction::factory()->count(50)->create([
            'sender_wallet_id' => $wallet->id,
            'status' => 'successful'
        ]);

        // Create specific transaction to search for
        $specificTransaction = Transaction::factory()->create([
            'sender_wallet_id' => $wallet->id,
            'description' => 'Unique test payment for groceries',
            'status' => 'successful'
        ]);

        $this->actingAs($user, 'sanctum');

        // Test search by description
        $response = $this->getJson('/api/transactions?search_text=groceries');
        $response->assertStatus(200);
        $transactions = $response->json('data.data');
        $this->assertCount(1, $transactions);
        $this->assertEquals($specificTransaction->id, $transactions[0]['id']);

        // Test search by amount
        $response = $this->getJson('/api/transactions?search_text=' . $specificTransaction->amount);
        $response->assertStatus(200);
        $transactions = $response->json('data.data');
        $this->assertGreaterThanOrEqual(1, count($transactions));

        // Test search with no results
        $response = $this->getJson('/api/transactions?search_text=nonexistent');
        $response->assertStatus(200);
        $transactions = $response->json('data.data');
        $this->assertCount(0, $transactions);
    }

    public function test_pagination_works_with_large_datasets()
    {
        $user = User::factory()->create();
        $wallet = UserWallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        // Create 25 transactions
        Transaction::factory()->count(25)->create([
            'sender_wallet_id' => $wallet->id,
            'status' => 'successful'
        ]);

        $this->actingAs($user, 'sanctum');

        // Test first page
        $response = $this->getJson('/api/transactions?per_page=10&page=1');
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(10, $data['data']);
        $this->assertEquals(1, $data['meta']['current_page']);
        $this->assertEquals(3, $data['meta']['last_page']);

        // Test second page
        $response = $this->getJson('/api/transactions?per_page=10&page=2');
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(10, $data['data']);
        $this->assertEquals(2, $data['meta']['current_page']);

        // Test last page
        $response = $this->getJson('/api/transactions?per_page=10&page=3');
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(5, $data['data']); // Last 5 transactions
        $this->assertEquals(3, $data['meta']['current_page']);
    }
}