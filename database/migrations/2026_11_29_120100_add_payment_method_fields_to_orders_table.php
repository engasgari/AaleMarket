<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('payment_method_id')
                ->nullable()
                ->after('shipping_method_name')
                ->constrained('payment_methods')
                ->nullOnDelete();
            $table->string('payment_method_name')->nullable()->after('payment_method_id');
            $table->string('payment_method_type', 32)->nullable()->after('payment_method_name');
            $table->string('payment_reference')->nullable()->after('payment_method_type');
            $table->text('payment_note')->nullable()->after('payment_reference');
            $table->timestamp('payment_reported_at')->nullable()->after('payment_note');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_method_id');
            $table->dropColumn([
                'payment_method_name',
                'payment_method_type',
                'payment_reference',
                'payment_note',
                'payment_reported_at',
            ]);
        });
    }
};
