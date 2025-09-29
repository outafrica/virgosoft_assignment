<?php

namespace Database\Seeders;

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
        // Create sender user
        $sender = User::create([
            'name' => 'Sender User',
            'email' => 'sender@user.com',
            'password' => Hash::make('password'),
        ]);

        // Create sender wallet with static account number
        UserWallet::create([
            'user_id' => $sender->id,
            'account_number' => 12345678, // Static 8-digit account number
            'balance' => 50000.00, // Starting balance
            'currency' => 'AED', // Default currency
        ]);

        // Create receiver user
        $receiver = User::create([
            'name' => 'Receiver User',
            'email' => 'receiver@user.com',
            'password' => Hash::make('password'),
        ]);

        // Create receiver wallet with static account number
        UserWallet::create([
            'user_id' => $receiver->id,
            'account_number' => 87654321, // Static 8-digit account number
            'balance' => 1000.00, // Starting balance
            'currency' => 'AED', // Default currency
        ]);

        $this->command->info('Test users created successfully!');
        $this->command->info("Sender: sender@user.com - Account: 12345678");
        $this->command->info("Receiver: receiver@user.com - Account: 87654321");
    }
}