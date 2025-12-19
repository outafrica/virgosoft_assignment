<?php

namespace App\Traits;

trait CommissionTrait
{
    /**
     * Calculate commission fee for a trade
     *
     * Commission = configurable % of the matched USD value
     * Example: 0.01 BTC @ 95,000 USD = 950 USD volume.
     * Fee (at 1.5%) = 950 * 0.015 = 14.25 USD
     *
     * @param float $amount The trade amount (in crypto)
     * @param float $price The execution price (in USD)
     * @return float The commission fee in USD
     */
    public static function calculateCommission(float $amount, float $price): float
    {
        $tradeVolume = $amount * $price;
        $commissionRate = config('trading.commission_rate', 0.015); // Default 1.5%

        return round($tradeVolume * $commissionRate, 2);
    }
}
