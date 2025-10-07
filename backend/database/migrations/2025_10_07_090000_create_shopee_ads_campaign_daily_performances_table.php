<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopee_ads_campaign_daily_performances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('campaign_id');
            $table->date('date');
            $table->unsignedBigInteger('impression')->nullable();
            $table->unsignedBigInteger('clicks')->nullable();
            $table->decimal('ctr', 8, 4)->nullable();
            $table->unsignedBigInteger('direct_order')->nullable();
            $table->unsignedBigInteger('broad_order')->nullable();
            $table->decimal('direct_conversions', 8, 4)->nullable();
            $table->decimal('broad_conversions', 8, 4)->nullable();
            $table->unsignedBigInteger('direct_item_sold')->nullable();
            $table->unsignedBigInteger('broad_item_sold')->nullable();
            $table->decimal('direct_gmv', 14, 2)->nullable();
            $table->decimal('broad_gmv', 14, 2)->nullable();
            $table->decimal('expense', 14, 2)->nullable();
            $table->decimal('cost_per_conversion', 14, 2)->nullable();
            $table->decimal('direct_roas', 8, 4)->nullable();
            $table->decimal('broad_roas', 8, 4)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'campaign_id', 'date'], 'uniq_campaign_date');
            $table->index(['shop_id', 'date']);
            $table->index('campaign_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopee_ads_campaign_daily_performances');
    }
};

