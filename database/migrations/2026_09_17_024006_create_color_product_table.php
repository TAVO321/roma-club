<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('color_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('color_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        // Backfill: migra el color único actual al pivot.
        foreach (DB::table('products')->whereNotNull('color_id')->pluck('color_id', 'id') as $productId => $colorId) {
            DB::table('color_product')->insert([
                'product_id' => $productId,
                'color_id' => $colorId,
                'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('color_product');
    }
};
