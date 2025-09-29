<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\UserWallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = $this->faker->randomFloat(2, 10, 1000);
        $commissionAmount = round($amount * 0.015, 2);
        $totalAmount = $amount + $commissionAmount;

        return [
            'sender_wallet_id' => UserWallet::factory(),
            'receiver_wallet_id' => UserWallet::factory(),
            'amount' => $amount,
            'commission_amount' => $commissionAmount,
            'total_amount' => $totalAmount,
            'status' => $this->faker->randomElement(['pending', 'successful', 'failed']),
            'description' => $this->faker->sentence(),
        ];
    }

    /**
     * Indicate that the transaction is successful.
     */
    public function successful(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'successful',
        ]);
    }

    /**
     * Indicate that the transaction is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    /**
     * Indicate that the transaction is failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'failed',
        ]);
    }
}