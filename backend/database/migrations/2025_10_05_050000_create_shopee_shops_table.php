<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopee_shops', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->unique();
            $table->unsignedBigInteger('main_account_id')->nullable();
            $table->string('region', 8)->nullable();
            $table->string('name')->nullable();
            $table->string('status', 32)->nullable();
            $table->timestamp('last_authorized_at')->nullable();
            $table->timestamp('last_synchronized_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopee_shops');
    }
};
