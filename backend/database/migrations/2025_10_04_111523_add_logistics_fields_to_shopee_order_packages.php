<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopee_order_packages', function (Blueprint $table) {
            $table->string('fulfillment_status', 64)->nullable()->after('package_status');
            $table->timestamp('status_updated_at')->nullable()->after('fulfillment_status');
            $table->boolean('allow_self_design_awb')->nullable()->after('status_updated_at');
            $table->integer('days_to_ship')->nullable()->after('allow_self_design_awb');
            $table->timestamp('package_ship_by_date')->nullable()->after('days_to_ship');
            $table->timestamp('pickup_done_time')->nullable()->after('package_ship_by_date');
            $table->boolean('is_split_up')->nullable()->after('pickup_done_time');
            $table->json('pending_terms')->nullable()->after('is_split_up');
            $table->integer('parcel_chargeable_weight_gram')->nullable()->after('pending_terms');
            $table->timestamp('tracking_number_expiration_at')->nullable()->after('parcel_chargeable_weight_gram');
            $table->json('recipient_address_snapshot')->nullable()->after('tracking_number_expiration_at');
        });
    }

    public function down(): void
    {
        Schema::table('shopee_order_packages', function (Blueprint $table) {
            $table->dropColumn([
                'fulfillment_status',
                'status_updated_at',
                'allow_self_design_awb',
                'days_to_ship',
                'package_ship_by_date',
                'pickup_done_time',
                'is_split_up',
                'pending_terms',
                'parcel_chargeable_weight_gram',
                'tracking_number_expiration_at',
                'recipient_address_snapshot',
            ]);
        });
    }
};
