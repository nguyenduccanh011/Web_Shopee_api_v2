<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopee_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('main_account_id')->nullable();
            $table->string('order_sn')->unique();
            $table->string('region', 16)->nullable();
            $table->string('currency', 16)->nullable();
            $table->string('order_status', 64)->nullable();
            $table->string('payment_method', 128)->nullable();
            $table->string('shipping_carrier', 191)->nullable();
            $table->boolean('cod')->default(false);
            $table->decimal('total_amount', 14, 2)->nullable();
            $table->string('buyer_user_id', 64)->nullable();
            $table->string('buyer_username', 191)->nullable();
            $table->text('buyer_note')->nullable();
            $table->string('recipient_name', 191)->nullable();
            $table->string('recipient_phone', 64)->nullable();
            $table->string('recipient_country', 16)->nullable();
            $table->string('recipient_state', 191)->nullable();
            $table->string('recipient_city', 191)->nullable();
            $table->string('recipient_district', 191)->nullable();
            $table->string('recipient_town', 191)->nullable();
            $table->string('recipient_zipcode', 32)->nullable();
            $table->text('recipient_address')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamp('updated_at_remote')->nullable();
            $table->timestamp('ship_by_date')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index('shop_id');
            $table->index('order_status');
            $table->index('placed_at');
        });

        Schema::create('shopee_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopee_order_id')->constrained('shopee_orders')->cascadeOnDelete();
            $table->string('order_sn');
            $table->string('item_id', 64)->nullable();
            $table->string('item_name')->nullable();
            $table->string('item_sku', 191)->nullable();
            $table->string('model_id', 64)->nullable();
            $table->string('model_name')->nullable();
            $table->string('model_sku', 191)->nullable();
            $table->integer('model_quantity_purchased')->nullable();
            $table->integer('model_original_quantity')->nullable();
            $table->decimal('model_original_price', 14, 2)->nullable();
            $table->decimal('model_discounted_price', 14, 2)->nullable();
            $table->decimal('model_total_price', 14, 2)->nullable();
            $table->string('promotion_type', 128)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index('order_sn');
            $table->index('item_id');
        });

        Schema::create('shopee_order_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopee_order_id')->constrained('shopee_orders')->cascadeOnDelete();
            $table->string('order_sn');
            $table->string('package_number')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('shipping_carrier', 191)->nullable();
            $table->unsignedBigInteger('logistics_channel_id')->nullable();
            $table->string('package_status', 128)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index('order_sn');
            $table->index('package_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopee_order_packages');
        Schema::dropIfExists('shopee_order_items');
        Schema::dropIfExists('shopee_orders');
    }
};
