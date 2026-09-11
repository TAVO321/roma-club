<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['product_id', 'category_id']);
        });

        DB::table('category_product')->insertUsing(
            ['product_id', 'category_id', 'created_at', 'updated_at'],
            DB::table('products')
                ->select(['id as product_id', 'category_id'])
                ->whereNotNull('category_id')
                ->addSelect(DB::raw('CURRENT_TIMESTAMP as created_at'), DB::raw('CURRENT_TIMESTAMP as updated_at')),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('category_product');
    }
};
