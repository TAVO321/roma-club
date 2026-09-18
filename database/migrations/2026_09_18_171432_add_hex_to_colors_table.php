<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COMMON_HEX = [
        'negro' => '#111111',
        'blanco' => '#FFFFFF',
        'rojo' => '#DC2626',
        'cafe' => '#78350F',
        'café' => '#78350F',
        'marron' => '#78350F',
        'marrón' => '#78350F',
        'azul' => '#2563EB',
        'verde' => '#16A34A',
        'amarillo' => '#EAB308',
        'naranja' => '#F97316',
        'gris' => '#6B7280',
        'rosa' => '#EC4899',
        'morado' => '#7C3AED',
        'celeste' => '#38BDF8',
        'beige' => '#D6C7A1',
        'dorado' => '#C9A227',
        'plateado' => '#C0C0C0',
        'natural' => '#D6C7A1',
    ];

    public function up(): void
    {
        Schema::table('colors', function (Blueprint $table) {
            $table->string('hex', 9)->nullable()->after('name');
        });

        foreach (DB::table('colors')->get(['id', 'name']) as $color) {
            $hex = self::COMMON_HEX[strtolower($color->name)] ?? null;

            if ($hex !== null) {
                DB::table('colors')->where('id', $color->id)->update(['hex' => $hex]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('colors', function (Blueprint $table) {
            $table->dropColumn('hex');
        });
    }
};
