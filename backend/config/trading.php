<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Commission Rate
    |--------------------------------------------------------------------------
    |
    | The commission rate (as a decimal) to be charged on each trade.
    | Example: 0.015 = 1.5%
    |
    | This fee is calculated on the total USD value of the trade and
    | deducted from the buyer.
    |
    */

    'commission_rate' => env('TRADING_COMMISSION_RATE', 0.015),

];
