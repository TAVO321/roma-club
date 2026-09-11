<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega índices compuestos para los filtros más usados del catálogo
     * y para la búsqueda de apartados por estado/vencimiento.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['status', 'expires_at']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['active', 'gender']);
            $table->index(['active', 'color']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['active', 'gender']);
            $table->dropIndex(['active', 'color']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
        });
    }
};
