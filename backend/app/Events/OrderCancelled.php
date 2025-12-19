<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class OrderCancelled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Order $order
    ) {
        // Log when event is created
        Log::info('OrderCancelled Event Created', [
            'event_data' => [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'symbol' => $order->asset?->symbol?->value ?? 'unknown',
                'side' => $order->side?->value ?? 'unknown',
                'amount' => $order->amount,
                'price' => $order->price,
                'status' => $order->status?->value ?? 'unknown',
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
            new PrivateChannel('private-user.' . $this->order->user_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'order.cancelled';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $broadcastData = [
            'order' => $this->order->toArray(),
            'type' => 'order_cancelled',
            'message' => 'Order cancelled successfully',
            'timestamp' => now()->toISOString(),
        ];

        Log::info('OrderCancelled Broadcasting Data', [
            'channel' => 'user.' . $this->order->user_id,
            'event_name' => 'order.cancelled',
            'broadcast_data' => $broadcastData,
        ]);

        return $broadcastData;
    }
}
