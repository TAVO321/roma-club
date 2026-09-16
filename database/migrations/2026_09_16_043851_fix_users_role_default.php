<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El registro de usuarios no setea 'role' y el default de la columna era 'client'
     * (inglés), pero la app valida/normaliza con 'cliente'/'admin'. Los usuarios
     * registrados quedaban con rol 'client' inválido, lo que rompía la edición
     * en el panel admin (validación in:cliente,admin).
     */
    public function up(): void
    {
        DB::table('users')->where('role', 'client')->update(['role' => 'cliente']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('cliente')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'cliente')->update(['role' => 'client']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('client')->change();
        });
    }
};
