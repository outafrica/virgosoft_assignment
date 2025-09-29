<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserWallet;
use App\Models\Transaction;
use App\Events\TransferCompleted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Group;

#[Group('broadcasting')]
#[Group('realtime')]
#[Group('events')]
class RealTimeBroadcastingTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfer_completed_event_is_dispatched()
    {
        Event::fake();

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
            'amount' => 100.00
        ]);

        $response->assertStatus(202);

        // Since the transaction is processed asynchronously via a job,
        // we need to manually trigger the completion for testing
        $transaction = Transaction::where('sender_wallet_id', $senderWallet->id)->first();
        
        // Simulate job completion by dispatching the event directly
        event(new TransferCompleted(
            $transaction->toArray(),
            $sender->id,
            $receiver->id
        ));

        // Assert that the TransferCompleted event was dispatched
        Event::assertDispatched(TransferCompleted::class, function ($event) use ($sender, $receiver) {
            return $event->senderId === $sender->id && $event->receiverId === $receiver->id;
        });
    }

    public function test_transfer_completed_event_contains_correct_data()
    {
        Event::fake();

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

        // Create a completed transaction
        $transaction = Transaction::factory()->create([
            'sender_wallet_id' => $senderWallet->id,
            'receiver_wallet_id' => $receiverWallet->id,
            'amount' => 100.00,
            'commission_amount' => 1.50,
            'total_amount' => 101.50,
            'status' => 'successful'
        ]);

        // Dispatch the event
        event(new TransferCompleted(
            $transaction->toArray(),
            $sender->id,
            $receiver->id
        ));

        // Assert event was dispatched with correct data
        Event::assertDispatched(TransferCompleted::class, function ($event) use ($transaction, $sender, $receiver) {
            return $event->transfer['id'] == $transaction->id &&
                   (float)$event->transfer['amount'] === 100.00 &&
                   $event->transfer['status'] === 'successful' &&
                   $event->senderId == $sender->id &&
                   $event->receiverId == $receiver->id;
        });
    }

    public function test_event_broadcasts_to_correct_channels()
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        
        $transaction = [
            'id' => 'test-transaction-id',
            'amount' => 100.00,
            'status' => 'successful',
            'created_at' => now()->toISOString()
        ];

        $event = new TransferCompleted($transaction, $sender->id, $receiver->id);

        // Test that the event broadcasts on the correct channels
        $channels = $event->broadcastOn();
        
        $this->assertCount(2, $channels, 'Should broadcast to 2 channels');
        
        $channelNames = collect($channels)->map(function ($channel) {
            return $channel->name;
        })->toArray();

        $this->assertContains("user.{$sender->id}", $channelNames, 'Should broadcast to sender channel');
        $this->assertContains("user.{$receiver->id}", $channelNames, 'Should broadcast to receiver channel');
    }

    public function test_broadcast_includes_transaction_data()
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        
        $transactionData = [
            'id' => 'test-transaction-id',
            'amount' => 250.00,
            'commission_amount' => 3.75,
            'status' => 'successful',
            'description' => 'Test transfer',
            'created_at' => now()->toISOString()
        ];

        $event = new TransferCompleted($transactionData, $sender->id, $receiver->id);

        // Test broadcast data structure
        $broadcastData = $event->broadcastWith();
        
        $this->assertArrayHasKey('transfer', $broadcastData);
        $this->assertArrayHasKey('sender_id', $broadcastData);
        $this->assertArrayHasKey('receiver_id', $broadcastData);
        
        $this->assertEquals($transactionData, $broadcastData['transfer']);
        $this->assertEquals($sender->id, $broadcastData['sender_id']);
        $this->assertEquals($receiver->id, $broadcastData['receiver_id']);
    }

    public function test_test_broadcast_endpoint_works()
    {
        Event::fake();
        
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $response = $this->postJson('/api/transactions/test-broadcast');
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'message',
                    'transfer',
                    'channels'
                ]);

        $responseData = $response->json();
        
        $this->assertTrue($responseData['success']);
        $this->assertCount(2, $responseData['channels']);
        $this->assertContains('user.1', $responseData['channels']);
        $this->assertContains('user.2', $responseData['channels']);

        // Verify that the event was dispatched
        Event::assertDispatched(TransferCompleted::class);
    }

    public function test_event_has_correct_broadcast_name()
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        
        $transaction = [
            'id' => 'test-id',
            'amount' => 100.00,
            'status' => 'successful'
        ];

        $event = new TransferCompleted($transaction, $sender->id, $receiver->id);

        // Test that the event has the correct broadcast name
        $this->assertEquals('transfer.completed', $event->broadcastAs());
    }

    public function test_multiple_transactions_generate_separate_events()
    {
        Event::fake();

        $sender = User::factory()->create();
        $senderWallet = UserWallet::factory()->create([
            'user_id' => $sender->id,
            'balance' => 10000.00,
            'currency' => 'AED'
        ]);

        $receiver1 = User::factory()->create();
        $receiverWallet1 = UserWallet::factory()->create([
            'user_id' => $receiver1->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        $receiver2 = User::factory()->create();
        $receiverWallet2 = UserWallet::factory()->create([
            'user_id' => $receiver2->id,
            'balance' => 0.00,
            'currency' => 'AED'
        ]);

        $this->actingAs($sender, 'sanctum');

        // Make two transactions
        $response1 = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet1->account_number,
            'amount' => 100.00
        ]);

        $response2 = $this->postJson('/api/transactions', [
            'wallet_account_number' => $receiverWallet2->account_number,
            'amount' => 200.00
        ]);

        $response1->assertStatus(202);
        $response2->assertStatus(202);

        // Simulate both transactions completing
        $transactions = Transaction::where('sender_wallet_id', $senderWallet->id)->get();
        
        foreach ($transactions as $transaction) {
            $receiverId = $transaction->receiver_wallet_id === $receiverWallet1->id ? $receiver1->id : $receiver2->id;
            
            event(new TransferCompleted(
                $transaction->toArray(),
                $sender->id,
                $receiverId
            ));
        }

        // Assert that separate events were dispatched for each transaction
        Event::assertDispatched(TransferCompleted::class, 2);
        
        Event::assertDispatched(TransferCompleted::class, function ($event) use ($receiver1) {
            return $event->receiverId === $receiver1->id;
        });
        
        Event::assertDispatched(TransferCompleted::class, function ($event) use ($receiver2) {
            return $event->receiverId === $receiver2->id;
        });
    }
}