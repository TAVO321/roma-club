<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Pasa las definiciones base de festividades y su calendario inicial a la
     * tabla settings. Así los nombres, mensajes, íconos y fechas viven en BD
     * y no dependen del archivo de configuración una vez instalado.
     */
    public function up(): void
    {
        $now = now();
        $rows = [];

        $themes = config('festivities.themes', []);

        if (is_array($themes) && $themes !== []) {
            $rows[] = [
                'key' => 'festivity_builtin_themes',
                'value' => json_encode($themes, JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $schedule = config('festivities.schedule', []);

        if (is_array($schedule) && $schedule !== []) {
            $rows[] = [
                'key' => 'festivity_schedule',
                'value' => json_encode($schedule),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('settings')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        // Solo quitamos las definiciones base; el calendario pudo haber sido
        // modificado por el admin después de la migración y no debe perderse.
        DB::table('settings')->where('key', 'festivity_builtin_themes')->delete();
    }
};
