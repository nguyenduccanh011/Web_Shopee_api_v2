<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopee_ads_campaigns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('campaign_id');
            $table->string('ad_type', 32)->nullable();
            $table->string('region', 16)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'campaign_id']);
            $table->index('ad_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopee_ads_campaigns');
    }
};
