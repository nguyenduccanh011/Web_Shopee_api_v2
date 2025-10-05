<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopee_ads_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->decimal('total_balance', 14, 2)->nullable();
            $table->unsignedBigInteger('data_timestamp')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index('shop_id');
            $table->index('data_timestamp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopee_ads_balances');
    }
};
