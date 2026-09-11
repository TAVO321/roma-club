<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('size', 60)->nullable()->change();
        });

        Schema::table('stock_alerts', function (Blueprint $table) {
            $table->string('size', 60)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('size', 8)->nullable()->change();
        });

        Schema::table('stock_alerts', function (Blueprint $table) {
            $table->string('size', 8)->nullable()->change();
        });
    }
};
