<?php

namespace Database\Seeders;

use App\Enums\AssetSymbol;
use App\Models\Asset;
use App\Models\User;
use App\Models\UserWallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create buyer user
        $buyer = User::create([
            'name' => 'Buyer User',
            'email' => 'buyer@user.com',
            'password' => Hash::make('password'),
        ]);

        // Create buyer wallet with static account number
        UserWallet::create([
            'user_id' => $buyer->id,
            'account_number' => 12345678, // Static 8-digit account number
            'balance' => 50000.00, // Starting balance
            'currency' => 'USD', // Default currency
        ]);

        // Create buyer asset - ETH only
        Asset::create([
            'user_id' => $buyer->id,
            'symbol' => AssetSymbol::ETH,
            'amount' => 5.0,
            'locked_amount' => 0,
        ]);

        // Create seller user
        $seller = User::create([
            'name' => 'Seller User',
            'email' => 'seller@user.com',
            'password' => Hash::make('password'),
        ]);

        // Create seller wallet with static account number
        UserWallet::create([
            'user_id' => $seller->id,
            'account_number' => 87654321, // Static 8-digit account number
            'balance' => 1000.00, // Starting balance
            'currency' => 'USD', // Default currency
        ]);

        // Create seller assets - BTC and ETH
        Asset::create([
            'user_id' => $seller->id,
            'symbol' => AssetSymbol::BTC,
            'amount' => 2.0,
            'locked_amount' => 0,
        ]);

        Asset::create([
            'user_id' => $seller->id,
            'symbol' => AssetSymbol::ETH,
            'amount' => 10.0,
            'locked_amount' => 0,
        ]);

        $this->command->info('Test users created successfully!');
        $this->command->info("Buyer: buyer@user.com - Account: 12345678 - ETH: 5.0");
        $this->command->info("Seller: seller@user.com - Account: 87654321 - BTC: 2.0, ETH: 10.0");
    }
}
