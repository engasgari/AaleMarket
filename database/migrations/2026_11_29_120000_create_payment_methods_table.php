<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('name');
            $table->string('code', 64)->unique();
            $table->string('type', 32)->index(); // online | cash | card_transfer
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('bank_name')->nullable();
            $table->string('account_holder')->nullable();
            $table->string('card_number', 40)->nullable();
            $table->string('account_number', 40)->nullable();
            $table->string('sheba', 40)->nullable();
            $table->string('finance_phone', 40)->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
