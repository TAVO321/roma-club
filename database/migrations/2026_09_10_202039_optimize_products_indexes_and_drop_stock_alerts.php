<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index('active');
            $table->index('featured');
            $table->index('stock_total');
            $table->index('brand_id');
            $table->index('category_id');
            $table->index('created_at');
        });

        Schema::dropIfExists('stock_alerts');
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['active']);
            $table->dropIndex(['featured']);
            $table->dropIndex(['stock_total']);
            $table->dropIndex(['brand_id']);
            $table->dropIndex(['category_id']);
            $table->dropIndex(['created_at']);
        });
    }
};
