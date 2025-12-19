<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Trade;
// use App\Models\Transaction;
use App\Observers\OrderObserver;
use App\Observers\TradeObserver;
// use App\Observers\TransactionObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Order::observe(OrderObserver::class);
        Trade::observe(TradeObserver::class);
    }
}
