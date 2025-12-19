<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class MatchOrderJob implements ShouldQueue
{
    use Queueable;

    /**
     * The asset symbol to match orders for (optional - matches all if null)
     */
    public ?string $symbol;

    /**
     * Create a new job instance.
     */
    public function __construct(?string $symbol = null)
    {
        $this->symbol = $symbol;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $symbols = $this->symbol ? [$this->symbol] : ['BTC', 'ETH'];
        $totalMatches = 0;

        foreach ($symbols as $sym) {
            try {
                $matchCount = Order::matchOrders($sym);
                $totalMatches += $matchCount;

                if ($matchCount > 0) {
                    Log::info("Order matching completed for {$sym}", [
                        'symbol' => $sym,
                        'matches' => $matchCount,
                    ]);
                }
            } catch (\Exception $e) {
                Log::error("Order matching failed for {$sym}", [
                    'symbol' => $sym,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                throw $e;
            }
        }

        if ($totalMatches > 0) {
            Log::info("Total order matches across all symbols: {$totalMatches}");
        }
    }
}
