<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopee_configs', function (Blueprint $table) {
            $table->id();
            $table->string('environment', 16)->unique(); // 'sandbox' | 'production'
            $table->string('partner_id')->nullable();
            $table->text('partner_key_encrypted')->nullable();
            $table->string('redirect_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopee_configs');
    }
};

