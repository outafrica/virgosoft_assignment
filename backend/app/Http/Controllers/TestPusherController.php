<?php

namespace App\Http\Controllers;

use Pusher\Pusher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TestPusherController extends Controller
{
    public function testDirect()
    {
        try {
            // Direct Pusher test without Laravel Broadcasting
            $pusher = new Pusher(
                env('PUSHER_APP_KEY'),
                env('PUSHER_APP_SECRET'),
                env('PUSHER_APP_ID'),
                [
                    'cluster' => env('PUSHER_APP_CLUSTER'),
                    'useTLS' => true
                ]
            );

            $data = [
                'transfer' => [
                    'id' => 'direct_test_' . time(),
                    'amount' => 100,
                    'message' => 'Direct Pusher test'
                ],
                'timestamp' => now()->toISOString()
            ];

            // Send to both channels
            $result1 = $pusher->trigger('user.1', 'transfer.completed', $data);
            $result2 = $pusher->trigger('user.2', 'transfer.completed', $data);

            Log::info('Direct Pusher test', [
                'result1' => $result1,
                'result2' => $result2,
                'data' => $data
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Direct Pusher test sent',
                'results' => [
                    'user.1' => $result1,
                    'user.2' => $result2
                ],
                'data' => $data
            ]);
        } catch (\Exception $e) {
            Log::error('Direct Pusher test failed', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}