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
        Schema::create('shopee_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('main_account_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('item_status')->nullable();
            $table->string('item_name');
            $table->string('item_sku')->nullable();
            $table->string('description_type')->nullable();
            $table->longText('description')->nullable();
            $table->boolean('has_model')->default(false);
            $table->boolean('is_fulfillment_by_shopee')->default(false);
            $table->boolean('is_kit')->default(false);
            $table->boolean('deboost')->default(false);
            $table->boolean('is_preorder')->default(false);
            $table->unsignedInteger('days_to_ship')->nullable();
            $table->decimal('weight', 10, 3)->nullable();
            $table->unsignedInteger('package_length')->nullable();
            $table->unsignedInteger('package_width')->nullable();
            $table->unsignedInteger('package_height')->nullable();
            $table->json('price_info')->nullable();
            $table->json('images')->nullable();
            $table->json('promotion_images')->nullable();
            $table->json('logistic_info')->nullable();
            $table->json('stock_info')->nullable();
            $table->json('tier_variation')->nullable();
            $table->json('standardise_tier_variation')->nullable();
            $table->json('attributes')->nullable();
            $table->json('brand')->nullable();
            $table->json('videos')->nullable();
            $table->json('tags')->nullable();
            $table->json('complaint_policy')->nullable();
            $table->json('tax_info')->nullable();
            $table->json('compatibility_info')->nullable();
            $table->json('certification_info')->nullable();
            $table->json('advance_stock')->nullable();
            $table->integer('sale')->nullable();
            $table->integer('views')->nullable();
            $table->integer('likes')->nullable();
            $table->decimal('rating_star', 5, 2)->nullable();
            $table->integer('comment_count')->nullable();
            $table->timestamp('item_created_at')->nullable();
            $table->timestamp('item_updated_at')->nullable();
            $table->timestamp('scheduled_publish_time')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->json('list_payload')->nullable();
            $table->json('base_payload')->nullable();
            $table->json('extra_payload')->nullable();
            $table->timestamps();

            $table->unique(['item_id', 'shop_id']);
            $table->index(['shop_id', 'item_status']);
            $table->index('item_updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shopee_items');
    }
};
