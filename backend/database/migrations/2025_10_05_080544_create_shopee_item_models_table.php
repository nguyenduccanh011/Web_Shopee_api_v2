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
        Schema::create('shopee_item_models', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('shop_id');
            $table->string('model_name')->nullable();
            $table->string('model_sku')->nullable();
            $table->string('model_status')->nullable();
            $table->unsignedBigInteger('promotion_id')->nullable();
            $table->json('tier_index')->nullable();
            $table->json('price_info')->nullable();
            $table->json('stock_info')->nullable();
            $table->decimal('weight', 10, 3)->nullable();
            $table->unsignedInteger('package_length')->nullable();
            $table->unsignedInteger('package_width')->nullable();
            $table->unsignedInteger('package_height')->nullable();
            $table->boolean('is_fulfillment_by_shopee')->default(false);
            $table->json('model_payload')->nullable();
            $table->timestamps();

            $table->unique(['model_id', 'item_id', 'shop_id']);
            $table->index(['item_id', 'shop_id']);
        });

        Schema::table('shopee_item_models', function (Blueprint $table) {
            $table->foreign(['item_id', 'shop_id'])
                ->references(['item_id', 'shop_id'])
                ->on('shopee_items')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shopee_item_models', function (Blueprint $table) {
            $table->dropForeign(['item_id', 'shop_id']);
        });

        Schema::dropIfExists('shopee_item_models');
    }
};
