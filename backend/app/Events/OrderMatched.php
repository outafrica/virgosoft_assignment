<?php

namespace App\Events;

use App\Models\Trade;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class OrderMatched implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Trade $trade
    ) {
        // Log Pusher configuration when event is created
        Log::info('OrderMatched Event Created', [
            'event_data' => [
                'trade_id' => $trade->id,
                'buyer_id' => $trade->buyer_id,
                'seller_id' => $trade->seller_id,
                'symbol' => $trade->buyOrder?->asset?->symbol?->value ?? 'unknown',
                'amount' => $trade->amount,
                'price' => $trade->price,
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
            new PrivateChannel('private-user.' . $this->trade->buyer_id),
            new PrivateChannel('private-user.' . $this->trade->seller_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'order.matched';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $broadcastData = [
            'trade' => $this->trade->toArray(),
            'buyer_id' => $this->trade->buyer_id,
            'seller_id' => $this->trade->seller_id,
            'type' => 'order_matched',
            'message' => 'Order matched successfully',
            'timestamp' => now()->toISOString(),
        ];

        Log::info('OrderMatched Broadcasting Data', [
            'channels' => ['user.' . $this->trade->buyer_id, 'user.' . $this->trade->seller_id],
            'event_name' => 'order.matched',
            'broadcast_data' => $broadcastData,
            'broadcasting_driver' => config('broadcasting.default'),
            'is_broadcasting' => $this instanceof \Illuminate\Contracts\Broadcasting\ShouldBroadcast,
        ]);

        return $broadcastData;
    }
}
