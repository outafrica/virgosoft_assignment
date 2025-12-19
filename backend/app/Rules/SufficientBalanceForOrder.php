<?php

namespace App\Rules;

use App\Enums\AssetSymbol;
use App\Enums\OrderSide;
use App\Models\Asset;
use App\Models\UserWallet;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SufficientBalanceForOrder implements ValidationRule
{
    public function __construct(
        protected string $userId,
        protected OrderSide|string|null $side,
        protected AssetSymbol|string|null $symbol,
        protected float $amount,
        protected float $price
    ) {
    }

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Convert string to enum if needed
        $side = $this->side instanceof OrderSide ? $this->side : OrderSide::tryFrom($this->side ?? '');
        $symbol = $this->symbol instanceof AssetSymbol ? $this->symbol : AssetSymbol::tryFrom($this->symbol ?? '');

        // Skip validation if enum conversion failed (will be caught by enum validation rule)
        if (!$side || !$symbol) {
            return;
        }

        if ($side === OrderSide::SELL) {
            $this->validateAssetBalance($fail, $symbol);
        } elseif ($side === OrderSide::BUY) {
            $this->validateWalletBalance($fail);
        }
    }

    /**
     * Validate that user has sufficient assets for sell order
     */
    protected function validateAssetBalance(Closure $fail, AssetSymbol $symbol): void
    {
        $asset = Asset::where('user_id', $this->userId)
            ->where('symbol', $symbol)
            ->first();

        if (!$asset) {
            $fail("You don't have any {$symbol->value} assets to sell.");
            return;
        }

        $availableAmount = $asset->amount - $asset->locked_amount;

        if ($availableAmount < $this->amount) {
            $fail("Insufficient {$symbol->value} balance. Available: {$availableAmount}, Required: {$this->amount}");
        }
    }

    /**
     * Validate that user has sufficient wallet balance for buy order
     */
    protected function validateWalletBalance(Closure $fail): void
    {
        $totalCost = $this->amount * $this->price;

        $wallet = UserWallet::where('user_id', $this->userId)->first();

        if (!$wallet) {
            $fail("Wallet not found.");
            return;
        }

        if ($wallet->balance < $totalCost) {
            $fail("Insufficient wallet balance. Available: {$wallet->balance}, Required: {$totalCost}");
        }
    }
}
