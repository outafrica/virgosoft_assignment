<?php

namespace App\Traits;

use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait TransactionTrait
{
    use WalletTrait;
    /**
     * Get commission rate from environment variable
     */
    public function getCommissionRate(): float
    {
        return (float) config('app.commission_rate', 0.015);
    }

    /**
     * Calculate commission amount based on transaction amount
     */
    public function calculateCommission(float $amount): float
    {
        return round($amount * $this->getCommissionRate(), 2);
    }

    /**
     * Calculate total amount including commission
     */
    public function calculateTotalAmount(float $amount): float
    {
        return round($amount + $this->calculateCommission($amount), 2);
    }

    /**
     * Get commission rate as percentage
     */
    public function getCommissionRatePercentage(): float
    {
        return $this->getCommissionRate() * 100;
    }

    /**
     * Complete a transaction (release escrow and transfer funds)
     */
    public function completeTransaction(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            // Add amount to receiver first (commission stays with system)
            $this->creditWallet($transaction->receiverWallet, $transaction->amount);

            // Release escrow
            $escrow = $transaction->escrow;
            $escrow->update([
                'status' => 'released',
                'released_at' => now(),
            ]);

            // Update transaction status (this will trigger the observer)
            $transaction->update(['status' => 'successful']);

            // TransferCompleted event will be broadcast by the Transaction observer
            // when the status changes to 'successful'
        });
    }

    /**
     * Clear transaction-related caches using tags
     */
    public function clearTransactionCaches(): void
    {
        // Flush cache tags - clears all keys with the transactions tag
        Cache::tags(['transactions'])->flush();
    }
}
