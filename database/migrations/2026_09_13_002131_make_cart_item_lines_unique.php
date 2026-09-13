<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropIndex('cart_items_token_product_id_size_index');
            $table->unique(['user_id', 'product_id', 'size'], 'cart_items_user_product_size_unique');
            $table->unique(['token', 'product_id', 'size'], 'cart_items_token_product_size_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_user_product_size_unique');
            $table->dropUnique('cart_items_token_product_size_unique');
            $table->index(['token', 'product_id', 'size'], 'cart_items_token_product_id_size_index');
        });
    }
};
