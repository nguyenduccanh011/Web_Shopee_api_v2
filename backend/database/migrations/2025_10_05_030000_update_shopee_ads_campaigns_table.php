<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopee_ads_campaigns', function (Blueprint $table) {
            $table->string('name')->nullable()->after('region');
            $table->string('status', 32)->nullable()->after('name');
            $table->string('bidding_method', 32)->nullable()->after('status');
            $table->string('placement', 32)->nullable()->after('bidding_method');
            $table->decimal('budget', 14, 2)->nullable()->after('placement');
            $table->timestamp('start_time')->nullable()->after('budget');
            $table->timestamp('end_time')->nullable()->after('start_time');
            $table->boolean('enhanced_cpc')->nullable()->after('end_time');
            $table->decimal('roas_target', 8, 2)->nullable()->after('enhanced_cpc');
            $table->json('common_info')->nullable()->after('payload');
            $table->json('manual_bidding_info')->nullable()->after('common_info');
            $table->json('auto_bidding_info')->nullable()->after('manual_bidding_info');
            $table->json('auto_product_ads_info')->nullable()->after('auto_bidding_info');
        });
    }

    public function down(): void
    {
        Schema::table('shopee_ads_campaigns', function (Blueprint $table) {
            $table->dropColumn([
                'name',
                'status',
                'bidding_method',
                'placement',
                'budget',
                'start_time',
                'end_time',
                'enhanced_cpc',
                'roas_target',
                'common_info',
                'manual_bidding_info',
                'auto_bidding_info',
                'auto_product_ads_info',
            ]);
        });
    }
};
