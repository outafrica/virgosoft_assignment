<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TransferCompleted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $transfer;
    public $senderId;
    public $receiverId;

    /**
     * Create a new event instance.
     */
    public function __construct($transfer, $senderId, $receiverId)
    {
        $this->transfer = $transfer;
        $this->senderId = $senderId;
        $this->receiverId = $receiverId;
        
        // Log Pusher configuration when event is created
        Log::info('TransferCompleted Event Created', [
            'event_data' => [
                'transfer_id' => $transfer['id'] ?? 'unknown',
                'sender_id' => $senderId,
                'receiver_id' => $receiverId,
            ],
            'pusher_config' => [
                'broadcast_driver' => config('broadcasting.default'),
                'pusher_app_id' => config('broadcasting.connections.pusher.app_id'),
                'pusher_app_key' => config('broadcasting.connections.pusher.key'),
                'pusher_app_secret' => substr(config('broadcasting.connections.pusher.secret'), 0, 5) . '***',
                'pusher_cluster' => config('broadcasting.connections.pusher.options.cluster'),
                'pusher_host' => config('broadcasting.connections.pusher.options.host'),
                'pusher_port' => config('broadcasting.connections.pusher.options.port'),
                'pusher_scheme' => config('broadcasting.connections.pusher.options.scheme'),
                'pusher_encrypted' => config('broadcasting.connections.pusher.options.encrypted'),
                'pusher_use_tls' => config('broadcasting.connections.pusher.options.useTLS'),
            ],
            'env_values' => [
                'BROADCAST_CONNECTION' => env('BROADCAST_CONNECTION'),
                'PUSHER_APP_ID' => env('PUSHER_APP_ID'),
                'PUSHER_APP_KEY' => env('PUSHER_APP_KEY'),
                'PUSHER_APP_SECRET' => substr(env('PUSHER_APP_SECRET'), 0, 5) . '***',
                'PUSHER_APP_CLUSTER' => env('PUSHER_APP_CLUSTER'),
                'PUSHER_HOST' => env('PUSHER_HOST'),
                'PUSHER_PORT' => env('PUSHER_PORT'),
                'PUSHER_SCHEME' => env('PUSHER_SCHEME'),
            ]
        ]);
    }

    /**
     * Determine if this event should broadcast.
     */
    public function broadcastWhen(): bool
    {
        return true;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('user.' . $this->senderId),
            new Channel('user.' . $this->receiverId),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'transfer.completed';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $broadcastData = [
            'transfer' => $this->transfer,
            'sender_id' => $this->senderId,
            'receiver_id' => $this->receiverId,
            'type' => 'transfer_completed',
            'message' => 'Transfer completed successfully',
            'timestamp' => now()->toISOString(),
        ];
        
        Log::info('TransferCompleted Broadcasting Data', [
            'channels' => ['user.' . $this->senderId, 'user.' . $this->receiverId],
            'event_name' => 'transfer.completed',
            'broadcast_data' => $broadcastData,
            'broadcasting_driver' => config('broadcasting.default'),
            'is_broadcasting' => $this instanceof \Illuminate\Contracts\Broadcasting\ShouldBroadcast,
            'pusher_final_check' => [
                'app_id' => config('broadcasting.connections.pusher.app_id'),
                'key' => config('broadcasting.connections.pusher.key'),
                'cluster' => config('broadcasting.connections.pusher.options.cluster'),
            ]
        ]);

        return $broadcastData;
    }
}
