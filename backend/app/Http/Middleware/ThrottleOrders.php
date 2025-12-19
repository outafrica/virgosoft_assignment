<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleOrders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user) {
            return $next($request);
        }

        $symbol = $request->input('symbol');
        $side = $request->input('side');
        $price = $request->input('price');
        $amount = $request->input('amount');

        // Only throttle if basic inputs are valid
        if (!$symbol || !$side || !$price || !$amount) {
            return $next($request);
        }

        // Throttle 1: Limit orders for same symbol and side (10 per minute)
        $symbolSideKey = "orders:user:{$user->id}:symbol:{$symbol}:side:{$side}";
        $symbolSideAttempts = RateLimiter::tooManyAttempts($symbolSideKey, 10);

        if ($symbolSideAttempts) {
            $retryAfter = RateLimiter::availableIn($symbolSideKey);
            return response()->json([
                'message' => 'Too many orders for this symbol and side. Please try again later.',
                'errors' => [
                    'symbol' => ['Too many orders for this symbol and side within the last minute.']
                ],
                'retry_after' => $retryAfter
            ], 429);
        }

        // Throttle 2: Limit identical orders (same symbol, side, price, amount) (3 per minute)
        $identicalOrderKey = "orders:user:{$user->id}:symbol:{$symbol}:side:{$side}:price:{$price}:amount:{$amount}";
        $identicalOrderAttempts = RateLimiter::tooManyAttempts($identicalOrderKey, 3);

        if ($identicalOrderAttempts) {
            $retryAfter = RateLimiter::availableIn($identicalOrderKey);
            return response()->json([
                'message' => 'Too many identical orders. Please try again later.',
                'errors' => [
                    'amount' => ['Too many identical orders within the last minute.']
                ],
                'retry_after' => $retryAfter
            ], 429);
        }

        // Process the request
        $response = $next($request);

        // Only record attempts for successful or potentially valid requests
        // Don't count validation failures (422) toward throttling
        if ($response->getStatusCode() !== 422) {
            RateLimiter::hit($symbolSideKey, 60); // 60 seconds window
            RateLimiter::hit($identicalOrderKey, 60); // 60 seconds window
        }

        return $response;
    }
}
