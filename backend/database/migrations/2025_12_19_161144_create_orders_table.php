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
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->onDelete('cascade');
            $table->foreignUuid('asset_id')->constrained()->onDelete('cascade');
            $table->enum('side', ['buy', 'sell']);
            $table->decimal('price', 15, 2);
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['open', 'filled', 'cancelled'])->default('open');
            $table->timestamps();

            $table->index('user_id');
            $table->index('asset_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
