<?php

namespace App\Observers;

use App\Events\OrderMatched;
use App\Models\Trade;

class TradeObserver
{
    /**
     * Handle the Trade "created" event.
     */
    public function created(Trade $trade): void
    {
        // Load relationships needed for the event
        $trade->loadMissing(['buyer', 'seller', 'buyOrder', 'sellOrder']);

        // Broadcast order matched event to both buyer and seller
        broadcast(new OrderMatched($trade));
    }
}
