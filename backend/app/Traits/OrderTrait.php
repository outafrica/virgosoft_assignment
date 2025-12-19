<?php

namespace App\Traits;

use App\Enums\EscrowStatus;
use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use App\Models\Asset;
use App\Models\Escrow;
use App\Models\Order;
use App\Models\Trade;
use App\Models\UserWallet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait OrderTrait
{
    use CommissionTrait;
    /**
     * Match orders in the order book (Full Match Only - No Partial Fills)
     *
     * Matching Rules:
     * - New BUY → match with first SELL where sell.price <= buy.price AND sell.amount == buy.amount
     * - New SELL → match with first BUY where buy.price >= sell.price AND buy.amount == sell.amount
     *
     * @param string $symbol The asset symbol (BTC, ETH)
     * @return int Number of matches made
     */
    public static function matchOrders(string $symbol): int
    {
        \Log::info('OrderTrait::matchOrders - Starting order matching', [
            'symbol' => $symbol,
        ]);

        $matchCount = 0;

        DB::beginTransaction();

        try {
            // Get all open buy orders for this symbol, ordered by price (highest first), then oldest first
            $buyOrders = Order::with('asset')
                ->whereHas('asset', function ($query) use ($symbol) {
                    $query->where('symbol', $symbol);
                })
                ->where('side', OrderSide::BUY)
                ->where('status', OrderStatus::OPEN)
                ->orderBy('price', 'desc')
                ->orderBy('created_at', 'asc')
                ->lockForUpdate()
                ->get();

            // Get all open sell orders for this symbol, ordered by price (lowest first), then oldest first
            $sellOrders = Order::with('asset')
                ->whereHas('asset', function ($query) use ($symbol) {
                    $query->where('symbol', $symbol);
                })
                ->where('side', OrderSide::SELL)
                ->where('status', OrderStatus::OPEN)
                ->orderBy('price', 'asc')
                ->orderBy('created_at', 'asc')
                ->lockForUpdate()
                ->get();

            \Log::info('OrderTrait::matchOrders - Fetched orders', [
                'symbol' => $symbol,
                'buy_orders_count' => $buyOrders->count(),
                'sell_orders_count' => $sellOrders->count(),
            ]);

            // Try to match buy and sell orders (FULL MATCH ONLY)
            foreach ($buyOrders as $buyOrder) {
                if ($buyOrder->status !== OrderStatus::OPEN) {
                    continue;
                }

                foreach ($sellOrders as $sellOrder) {
                    if ($sellOrder->status !== OrderStatus::OPEN) {
                        continue;
                    }

                    // Skip if both orders belong to the same user (can't trade with yourself)
                    if ($buyOrder->user_id === $sellOrder->user_id) {
                        \Log::info('OrderTrait::matchOrders - Skipping self-match', [
                            'buy_order_id' => $buyOrder->id,
                            'sell_order_id' => $sellOrder->id,
                            'user_id' => $buyOrder->user_id,
                        ]);
                        continue;
                    }

                    // Check if prices match AND amounts are EXACTLY equal (full match only)
                    // New BUY → match with first SELL where sell.price <= buy.price AND amounts match
                    \Log::info('OrderTrait::matchOrders - Checking match', [
                        'buy_order_id' => $buyOrder->id,
                        'buy_price' => $buyOrder->price,
                        'buy_amount' => $buyOrder->amount,
                        'sell_order_id' => $sellOrder->id,
                        'sell_price' => $sellOrder->price,
                        'sell_amount' => $sellOrder->amount,
                        'price_match' => $buyOrder->price >= $sellOrder->price,
                        'amount_match' => $buyOrder->amount == $sellOrder->amount,
                    ]);

                    if ($buyOrder->price >= $sellOrder->price && $buyOrder->amount == $sellOrder->amount) {
                        \Log::info('OrderTrait::matchOrders - Match found! Executing trade', [
                            'buy_order_id' => $buyOrder->id,
                            'sell_order_id' => $sellOrder->id,
                        ]);

                        $tradeAmount = $buyOrder->amount; // Full amount
                        $tradePrice = $sellOrder->price; // Execute at sell order price

                        // Execute the trade
                        self::executeTrade($buyOrder, $sellOrder, $tradeAmount, $tradePrice, $symbol);

                        $matchCount++;

                        // Mark both orders as filled (keep original amount for historical record)
                        $buyOrder->status = OrderStatus::FILLED;
                        $buyOrder->save();

                        $sellOrder->status = OrderStatus::FILLED;
                        $sellOrder->save();

                        \Log::info('OrderTrait::matchOrders - Trade executed successfully', [
                            'buy_order_id' => $buyOrder->id,
                            'sell_order_id' => $sellOrder->id,
                            'match_count' => $matchCount,
                        ]);

                        break; // Move to next buy order
                    }
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return $matchCount;
    }

    /**
     * Create a buy order with balance validation and locking
     *
     * @param string $userId
     * @param string $assetId
     * @param float $price
     * @param float $amount
     * @return Order
     * @throws \Exception
     */
    public static function buyOrder(string $userId, string $assetId, float $price, float $amount): Order
    {
        return DB::transaction(function () use ($userId, $assetId, $price, $amount) {
            $totalCost = $amount * $price;

            // Get user's wallet with lock
            $wallet = UserWallet::where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new \Exception('User wallet not found');
            }

            // Check if user has sufficient balance
            if ($wallet->balance < $totalCost) {
                throw new \Exception('Insufficient balance. Required: ' . $totalCost . ', Available: ' . $wallet->balance);
            }

            // Deduct from available balance
            $wallet->balance -= $totalCost;
            $wallet->save();

            // Create the buy order as open
            $order = Order::create([
                'user_id' => $userId,
                'asset_id' => $assetId,
                'side' => OrderSide::BUY,
                'price' => $price,
                'amount' => $amount,
                'status' => OrderStatus::OPEN,
            ]);

            // Create escrow record to hold the funds for this buy order
            Escrow::create([
                'order_id' => $order->id,
                'amount' => $totalCost,
                'status' => EscrowStatus::HELD,
            ]);

            return $order;
        });
    }

    /**
     * Create a sell order with asset validation and locking
     *
     * @param string $userId
     * @param string $assetId
     * @param float $price
     * @param float $amount
     * @return Order
     * @throws \Exception
     */
    public static function sellOrder(string $userId, string $assetId, float $price, float $amount): Order
    {
        return DB::transaction(function () use ($userId, $assetId, $price, $amount) {
            // Get the asset to find the symbol
            $assetRecord = Asset::where('id', $assetId)->first();

            if (!$assetRecord) {
                throw new \Exception('Asset not found');
            }

            // Get user's asset with lock
            $userAsset = Asset::where('user_id', $userId)
                ->where('symbol', $assetRecord->symbol)
                ->lockForUpdate()
                ->first();

            if (!$userAsset) {
                throw new \Exception('User does not own this asset');
            }

            // Check if user has sufficient available amount
            if ($userAsset->amount < $amount) {
                throw new \Exception('Insufficient asset amount. Required: ' . $amount . ', Available: ' . $userAsset->amount);
            }

            // Move amount from available to locked
            $userAsset->amount -= $amount;
            $userAsset->locked_amount += $amount;
            $userAsset->save();

            // Create the sell order as open
            $order = Order::create([
                'user_id' => $userId,
                'asset_id' => $assetId,
                'side' => OrderSide::SELL,
                'price' => $price,
                'amount' => $amount,
                'status' => OrderStatus::OPEN,
            ]);

            return $order;
        });
    }

    /**
     * Cancel an open order and release locked USD or assets
     *
     * @param string $orderId
     * @return Order
     * @throws \Exception
     */
    public static function cancelOrder(string $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            // Get the order with lock
            $order = Order::with('asset')
                ->where('id', $orderId)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                throw new \Exception('Order not found');
            }

            // Only open orders can be cancelled
            if ($order->status !== OrderStatus::OPEN) {
                throw new \Exception('Only open orders can be cancelled. Current status: ' . $order->status->value);
            }

            if ($order->side === OrderSide::BUY) {
                // For BUY orders: Release escrow and return funds to wallet
                $totalCost = $order->amount * $order->price;

                // Find and release the escrow
                $escrow = Escrow::where('order_id', $order->id)
                    ->where('status', EscrowStatus::HELD)
                    ->first();

                if ($escrow) {
                    $escrow->status = EscrowStatus::CANCELLED;
                    $escrow->released_at = now();
                    $escrow->save();
                }

                // Return funds to user's wallet
                $wallet = UserWallet::where('user_id', $order->user_id)
                    ->lockForUpdate()
                    ->first();

                if ($wallet) {
                    $wallet->balance += $totalCost;
                    $wallet->save();
                }
            } else {
                // For SELL orders: Release locked assets
                $userAsset = Asset::where('user_id', $order->user_id)
                    ->where('symbol', $order->asset->symbol)
                    ->lockForUpdate()
                    ->first();

                if ($userAsset) {
                    // Move from locked back to available
                    $userAsset->locked_amount -= $order->amount;
                    $userAsset->amount += $order->amount;
                    $userAsset->save();
                }
            }

            // Mark order as cancelled
            $order->status = OrderStatus::CANCELLED;
            $order->save();

            return $order;
        });
    }

    /**
     * Execute a trade between a buy and sell order
     */
    protected static function executeTrade(
        Order $buyOrder,
        Order $sellOrder,
        float $amount,
        float $price,
        string $symbol
    ): void {
        $totalCost = $amount * $price;

        // Calculate commission fee (1.5% of trade volume by default)
        $commissionFee = self::calculateCommission($amount, $price);

        // Update buyer's assets (add crypto)
        $buyerAsset = Asset::firstOrCreate(
            [
                'user_id' => $buyOrder->user_id,
                'symbol' => $symbol,
            ],
            [
                'amount' => 0,
                'locked_amount' => 0,
            ]
        );
        $buyerAsset->amount += $amount;
        $buyerAsset->save();

        // Update seller's assets (reduce locked_amount)
        $sellerAsset = Asset::where('user_id', $sellOrder->user_id)
            ->where('symbol', $symbol)
            ->first();

        if ($sellerAsset) {
            $sellerAsset->locked_amount -= $amount;
            $sellerAsset->save();
        }

        // Update seller's wallet (add USD from the trade)
        $sellerWallet = UserWallet::where('user_id', $sellOrder->user_id)->first();
        if ($sellerWallet) {
            $sellerWallet->balance += $totalCost;
            $sellerWallet->save();
        }

        // Release escrow for the buy order
        $escrow = Escrow::where('order_id', $buyOrder->id)
            ->where('status', EscrowStatus::HELD)
            ->first();

        if ($escrow) {
            $escrow->status = EscrowStatus::RELEASED;
            $escrow->released_at = now();
            $escrow->save();
        }

        // Deduct commission fee from buyer's wallet
        $buyerWallet = UserWallet::where('user_id', $buyOrder->user_id)->first();
        if ($buyerWallet) {
            $buyerWallet->balance -= $commissionFee;
            $buyerWallet->save();
        }

        // Create trade record with fee (LAST STEP - triggers TradeObserver)
        $totalCost = ($price * $amount) + $commissionFee;

        Trade::create([
            'buy_order_id' => $buyOrder->id,
            'sell_order_id' => $sellOrder->id,
            'buyer_id' => $buyOrder->user_id,
            'seller_id' => $sellOrder->user_id,
            'symbol' => $symbol,
            'price' => $price,
            'amount' => $amount,
            'fee' => $commissionFee,
            'total_cost' => $totalCost,
        ]);
    }

    /**
     * Clear order-related caches using tags
     */
    public function clearOrderCaches(): void
    {
        // Flush cache tags - clears all keys with the orders tag
        Cache::tags(['orders'])->flush();
    }

    /**
     * Scope a query to filter orders by various criteria
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param array $filters Array of filters with field => value pairs
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFilterBy($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            // Skip if value is null or empty
            if (!$value) {
                continue;
            }

            // Convert enum to string value if necessary
            $filterValue = $value instanceof \BackedEnum ? $value->value : $value;

            // Special handling for symbol since it's in the related asset table
            if ($field === 'symbol') {
                $query->whereHas('asset', function ($q) use ($filterValue) {
                    $q->where('symbol', $filterValue);
                });
            } else {
                // For side and status, filter directly on the orders table
                $query->where($field, $filterValue);
            }
        }

        return $query;
    }

    /**
     * Calculate the total volume (price * amount) for the order
     */
    public function getVolumeAttribute(): float
    {
        return round($this->price * $this->amount, 2);
    }

    /**
     * Calculate the total cost including commission fee
     */
    public function getTotalCostAttribute(): float
    {
        $volume = $this->volume;
        $commission = self::calculateCommission($this->amount, $this->price);

        return round($volume + $commission, 2);
    }
}
