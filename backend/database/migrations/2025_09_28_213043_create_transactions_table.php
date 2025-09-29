<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('sender_wallet_id')->constrained('user_wallets')->onDelete('cascade');
            $table->foreignUuid('receiver_wallet_id')->constrained('user_wallets');
            $table->decimal('amount', 15, 2);
            $table->decimal('commission_amount', 15, 2);
            $table->decimal('total_amount', 15, 2);
            $table->enum('status', ['pending', 'successful', 'failed'])->default('pending');
            $table->string('description')->nullable();
            $table->timestamps();
            
            // Basic indexes for foreign keys and common filters
            $table->index('sender_wallet_id');
            $table->index('receiver_wallet_id');
            $table->index('status');
            $table->index('created_at');
            
            // Composite indexes for common query patterns (wallet + time-based sorting)
            $table->index(['sender_wallet_id', 'created_at'], 'idx_sender_wallet_created');
            $table->index(['receiver_wallet_id', 'created_at'], 'idx_receiver_wallet_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
