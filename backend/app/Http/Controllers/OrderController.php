<?php

namespace App\Http\Controllers;

use App\Enums\OrderSide;
use App\Http\Requests\AllOrdersRequest;
use App\Http\Requests\CreateLimitOrderRequest;
use App\Http\Resources\OrderResource;
use App\Jobs\MatchOrderJob;
use App\Models\Asset;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(AllOrdersRequest $request)
    {
        // Get authenticated user
        $user = auth()->user();

        // Get request parameters
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);
        $orderBy = $request->input('order_by', 'created_at');
        $orderDirection = $request->input('order_direction', 'desc');
        $symbol = $request->input('symbol');
        $side = $request->input('side');
        $status = $request->input('status');

        // Define cache key
        $symbolHash = $symbol ?? 'all-symbols';
        $sideHash = $side ?? 'all-sides';
        $statusHash = $status ?? 'all-statuses';
        $cacheKey = "orders:user:{$user->id}:page:$page:per_page:$perPage:order:$orderBy-$orderDirection:symbol:$symbolHash:side:$sideHash:status:$statusHash";

        $orders = Cache::tags(['orders'])->remember($cacheKey, now()->addMinutes(3), function () use ($user, $orderBy, $orderDirection, $perPage, $symbol, $side, $status) {
            return Order::with(['asset', 'user', 'buyTrades', 'sellTrades'])
                ->where('user_id', $user->id)
                ->filterBy([
                    'symbol' => $symbol,
                    'side' => $side,
                    'status' => $status,
                ])
                ->orderBy($orderBy, $orderDirection)
                ->paginate($perPage);
        });

        return OrderResource::collection($orders);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateLimitOrderRequest $request)
    {
        \Log::info('OrderController::store - Received request', [
            'raw_input' => $request->all(),
            'validated' => $request->validated(),
        ]);

        try {
            DB::beginTransaction();

            $user = auth()->user();

            // Get or create the asset by symbol to retrieve asset_id
            $asset = Asset::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'symbol' => $request->symbol,
                ],
                [
                    'amount' => 0,
                    'locked_amount' => 0,
                ]
            );

            // Call buyOrder or sellOrder based on side
            \Log::info('OrderController::store - Creating order', [
                'side' => $request->side,
                'side_value' => $request->side instanceof \BackedEnum ? $request->side->value : $request->side,
                'is_buy' => $request->side === OrderSide::BUY,
                'OrderSide_BUY' => OrderSide::BUY,
                'OrderSide_SELL' => OrderSide::SELL,
            ]);

            if ($request->side === OrderSide::BUY) {
                \Log::info('OrderController::store - Calling buyOrder');

                $order = Order::buyOrder(
                    $user->id,
                    $asset->id,
                    $request->price,
                    $request->amount
                );
            } else {
                \Log::info('OrderController::store - Calling sellOrder');

                $order = Order::sellOrder(
                    $user->id,
                    $asset->id,
                    $request->price,
                    $request->amount
                );
            }

            DB::commit();

            // Load relationships for the response
            $order->load(['asset', 'user']);

            return new OrderResource($order);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to create order',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function cancel(Order $order)
    {
        try {
            // Verify the order belongs to the authenticated user
            $user = auth()->user();

            if ($order->user_id !== $user->id) {
                return response()->json([
                    'message' => 'Unauthorized to cancel this order',
                ], 403);
            }

            // Cancel the order
            $cancelledOrder = Order::cancelOrder($order->id);

            // Load relationships for the response
            $cancelledOrder->load(['asset', 'user']);

            return new OrderResource($cancelledOrder);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel order',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Manually trigger order matching by dispatching the MatchOrderJob
     */
    public function matchOrders()
    {
        try {
            // Dispatch job to match all open orders
            MatchOrderJob::dispatch();

            return response()->json([
                'message' => 'Order matching job dispatched successfully',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to dispatch order matching job',
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
