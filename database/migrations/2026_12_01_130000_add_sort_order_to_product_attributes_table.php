<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_attributes', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('value_text');
        });

        // Keep the newest row when duplicates exist for the same product+attribute.
        $duplicates = DB::table('product_attributes')
            ->select('product_id', 'attribute_id', DB::raw('MAX(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('product_id', 'attribute_id')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicates as $row) {
            DB::table('product_attributes')
                ->where('product_id', $row->product_id)
                ->where('attribute_id', $row->attribute_id)
                ->where('id', '!=', $row->keep_id)
                ->delete();
        }

        Schema::table('product_attributes', function (Blueprint $table) {
            $table->unique(['product_id', 'attribute_id']);
        });
    }

    public function down(): void
    {
        Schema::table('product_attributes', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'attribute_id']);
            $table->dropColumn('sort_order');
        });
    }
};
