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
        DB::table('users')->update(['is_approved' => true]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['approval_code']);
            $table->dropColumn('approval_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('approval_code', 10)->nullable()->unique()->after('phone');
        });
    }
};
