<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Índices compuestos para los filtros más usados del catálogo
     * y para el listado de apartados de un usuario.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['active', 'brand_id']);
            $table->index(['active', 'category_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['active', 'brand_id']);
            $table->dropIndex(['active', 'category_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });
    }
};
