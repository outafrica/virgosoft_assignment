<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Order matching is now handled automatically by OrderObserver when orders are created
// Manual matching can be triggered via POST /api/orders/match endpoint
