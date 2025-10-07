<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopee_ads_campaign_hourly_performances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('campaign_id');
            $table->date('date');
            $table->unsignedTinyInteger('hour');
            $table->unsignedBigInteger('impression')->nullable();
            $table->unsignedBigInteger('clicks')->nullable();
            $table->decimal('ctr', 8, 4)->nullable();
            $table->decimal('expense', 14, 2)->nullable();
            $table->decimal('broad_gmv', 14, 2)->nullable();
            $table->unsignedBigInteger('broad_order')->nullable();
            $table->unsignedBigInteger('broad_order_amount')->nullable();
            $table->decimal('broad_roi', 8, 4)->nullable();
            $table->decimal('broad_cir', 8, 4)->nullable();
            $table->decimal('cr', 8, 4)->nullable();
            $table->decimal('cpc', 14, 2)->nullable();
            $table->unsignedBigInteger('direct_order')->nullable();
            $table->unsignedBigInteger('direct_order_amount')->nullable();
            $table->decimal('direct_gmv', 14, 2)->nullable();
            $table->decimal('direct_roi', 8, 4)->nullable();
            $table->decimal('direct_cir', 8, 4)->nullable();
            $table->decimal('direct_cr', 8, 4)->nullable();
            $table->decimal('cpdc', 14, 2)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'campaign_id', 'date', 'hour'], 'uniq_campaign_date_hour');
            $table->index(['shop_id', 'date']);
            $table->index('campaign_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopee_ads_campaign_hourly_performances');
    }
};

