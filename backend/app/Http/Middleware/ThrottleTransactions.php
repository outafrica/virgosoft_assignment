<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleTransactions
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

        $receiverAccount = $request->input('wallet_account_number');
        $amount = $request->input('amount');

        // Only throttle if basic inputs are valid
        if (!$receiverAccount || !$amount) {
            return $next($request);
        }

        // Throttle 1: Limit transactions to same recipient (5 per minute)
        $recipientKey = "transactions:user:{$user->id}:recipient:{$receiverAccount}";
        $recipientAttempts = RateLimiter::tooManyAttempts($recipientKey, 5);
        
        if ($recipientAttempts) {
            $retryAfter = RateLimiter::availableIn($recipientKey);
            return response()->json([
                'message' => 'Too many transactions to this recipient. Please try again later.',
                'errors' => [
                    'wallet_account_number' => ['Too many transactions to this recipient within the last minute.']
                ],
                'retry_after' => $retryAfter
            ], 429);
        }

        // Throttle 2: Limit same amount to same recipient (3 per minute)
        $amountKey = "transactions:user:{$user->id}:recipient:{$receiverAccount}:amount:{$amount}";
        $amountAttempts = RateLimiter::tooManyAttempts($amountKey, 3);
        
        if ($amountAttempts) {
            $retryAfter = RateLimiter::availableIn($amountKey);
            return response()->json([
                'message' => 'Too many transactions of this amount to this recipient. Please try again later.',
                'errors' => [
                    'amount' => ['Too many transactions of this amount to this recipient within the last minute.']
                ],
                'retry_after' => $retryAfter
            ], 429);
        }

        // Process the request
        $response = $next($request);

        // Only record attempts for successful or potentially valid requests
        // Don't count validation failures (422) toward throttling
        if ($response->getStatusCode() !== 422) {
            RateLimiter::hit($recipientKey, 60); // 60 seconds window
            RateLimiter::hit($amountKey, 60); // 60 seconds window
        }

        return $response;
    }
}