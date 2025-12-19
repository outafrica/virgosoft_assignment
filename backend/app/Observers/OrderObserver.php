<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Events\OrderCancelled;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        \Log::info('OrderObserver::created - Order created', [
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'side' => $order->side->value,
            'price' => $order->price,
            'amount' => $order->amount,
        ]);

        // Load the asset relationship to get the symbol
        $order->loadMissing('asset');

        // Try to match the order immediately
        if ($order->asset) {
            \Log::info('OrderObserver::created - Calling matchOrders', [
                'symbol' => $order->asset->symbol->value,
            ]);

            $matchCount = Order::matchOrders($order->asset->symbol->value);

            \Log::info('OrderObserver::created - matchOrders completed', [
                'symbol' => $order->asset->symbol->value,
                'match_count' => $matchCount,
            ]);
        } else {
            \Log::warning('OrderObserver::created - Asset not loaded for order', [
                'order_id' => $order->id,
            ]);
        }

        $this->clearOrderCaches();
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        // Check if order was just cancelled
        if ($order->isDirty('status') && $order->status === OrderStatus::CANCELLED) {
            // Load relationships needed for the event
            $order->loadMissing(['asset', 'user']);

            // Broadcast order cancelled event
            broadcast(new OrderCancelled($order));
        }

        $this->clearOrderCaches();
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        $this->clearOrderCaches();
    }

    /**
     * Handle the Order "restored" event.
     */
    public function restored(Order $order): void
    {
        $this->clearOrderCaches();
    }

    /**
     * Handle the Order "force deleted" event.
     */
    public function forceDeleted(Order $order): void
    {
        $this->clearOrderCaches();
    }

    /**
     * Clear all order-related caches
     */
    protected function clearOrderCaches(): void
    {
        Cache::tags(['orders'])->flush();
    }
}
