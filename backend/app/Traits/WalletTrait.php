<?php

namespace App\Traits;

use App\Models\UserWallet;
use Illuminate\Support\Facades\DB;

trait WalletTrait
{
    /**
     * Get user wallet by user ID
     */
    public function getUserWallet(string $userId): ?UserWallet
    {
        return UserWallet::where('user_id', $userId)->with('user')->first();
    }

    /**
     * Get user wallet by account number
     */
    public function getUserWalletByAccount(string $accountNumber): ?UserWallet
    {
        return UserWallet::where('account_number', $accountNumber)->with('user')->first();
    }

    /**
     * Check if wallet has sufficient balance for a given amount with locking
     */
    public function hasSufficientBalance(UserWallet $wallet, float $amount): bool
    {
        // Use pessimistic locking to prevent race conditions
        $currentBalance = UserWallet::where('id', $wallet->id)
            ->lockForUpdate()
            ->value('balance');
            
        return $currentBalance >= $amount;
    }


    /**
     * Get wallet balance
     */
    public function getWalletBalance(UserWallet $wallet): float
    {
        return (float) $wallet->balance;
    }

    /**
     * Update wallet balance (increment) with atomic operation
     */
    public function creditWallet(UserWallet $wallet, float $amount): bool
    {
        // Use atomic increment with where clause to prevent race conditions
        $affected = UserWallet::where('id', $wallet->id)
            ->increment('balance', $amount);
            
        return $affected > 0;
    }

    /**
     * Update wallet balance (decrement) with atomic operation and balance check
     */
    public function debitWallet(UserWallet $wallet, float $amount): bool
    {
        // Use atomic decrement with balance check to prevent negative balances
        $affected = UserWallet::where('id', $wallet->id)
            ->where('balance', '>=', $amount)
            ->decrement('balance', $amount);
            
        if ($affected === 0) {
            throw new \Exception('Insufficient balance or wallet not found');
        }
        
        return true;
    }

    /**
     * Transfer funds between wallets atomically
     */
    public function transferFunds(UserWallet $fromWallet, UserWallet $toWallet, float $amount): bool
    {
        // Use raw SQL for atomic transfer to prevent race conditions
        $affected = DB::statement('
            UPDATE user_wallets 
            SET balance = CASE 
                WHEN id = ? THEN balance - ?
                WHEN id = ? THEN balance + ?
            END
            WHERE id IN (?, ?) AND (
                SELECT balance FROM user_wallets WHERE id = ? FOR UPDATE
            ) >= ?
        ', [
            $fromWallet->id, $amount,
            $toWallet->id, $amount,
            $fromWallet->id, $toWallet->id,
            $fromWallet->id, $amount
        ]);

        return $affected;
    }
}