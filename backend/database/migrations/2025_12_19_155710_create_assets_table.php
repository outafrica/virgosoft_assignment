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
        Schema::create('assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->onDelete('cascade');
            $table->enum('symbol', ['BTC', 'ETH'])->default('BTC');
            $table->decimal('amount', 15, 2)->default(0)->comment('Available asset balance');
            $table->decimal('locked_amount', 15, 2)->default(0)->comment('Reserved for open sell orders');
            $table->timestamps();

            $table->index('user_id');
            $table->index('symbol');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
