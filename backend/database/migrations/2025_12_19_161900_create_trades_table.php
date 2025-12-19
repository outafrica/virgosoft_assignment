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
        Schema::create('trades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('buy_order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignUuid('sell_order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignUuid('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignUuid('seller_id')->constrained('users')->onDelete('cascade');
            $table->enum('symbol', ['BTC', 'ETH']);
            $table->decimal('price', 15, 2)->comment('Execution price');
            $table->decimal('amount', 15, 2)->comment('Trade amount');
            $table->decimal('fee', 15, 2)->default(0)->comment('Transaction fee');
            $table->decimal('total_cost', 15, 2)->comment('Total cost (price * amount)');
            $table->timestamps();

            $table->index('buy_order_id');
            $table->index('sell_order_id');
            $table->index('buyer_id');
            $table->index('seller_id');
            $table->index('symbol');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trades');
    }
};
