<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_product', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('category_id');
        });

        DB::table('category_product')
            ->orderBy('product_id')
            ->orderBy('id')
            ->get(['id', 'product_id'])
            ->groupBy('product_id')
            ->each(function ($rows) {
                foreach ($rows as $index => $row) {
                    DB::table('category_product')
                        ->where('id', $row->id)
                        ->update(['position' => $index]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('category_product', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
