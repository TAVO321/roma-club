<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('icon', 60)->nullable()->after('name');
        });

        DB::table('categories')->update([
            'icon' => DB::raw("CASE name
                WHEN 'Trekking' THEN 'mountain'
                WHEN 'Running' THEN 'run'
                WHEN 'Trail running' THEN 'trail'
                WHEN 'Botas' THEN 'boot'
                WHEN 'Lifestyle' THEN 'sneaker'
                ELSE icon END"),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
