<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopee_tokens', function (Blueprint $table) {
            $table->string('environment', 16)->default('production')->after('id');
        });

        // Drop existing unique index on (shop_id, main_account_id) if present
        Schema::table('shopee_tokens', function (Blueprint $table) {
            // Laravel default name for this unique key based on initial migration
            $table->dropUnique('shopee_tokens_shop_id_main_account_id_unique');
        });

        // Add new unique key including environment
        Schema::table('shopee_tokens', function (Blueprint $table) {
            $table->unique(['environment', 'shop_id', 'main_account_id'], 'shopee_tokens_env_shop_main_unique');
        });
    }

    public function down(): void
    {
        Schema::table('shopee_tokens', function (Blueprint $table) {
            $table->dropUnique('shopee_tokens_env_shop_main_unique');
        });

        Schema::table('shopee_tokens', function (Blueprint $table) {
            $table->unique(['shop_id', 'main_account_id']);
        });

        Schema::table('shopee_tokens', function (Blueprint $table) {
            $table->dropColumn('environment');
        });
    }
};

