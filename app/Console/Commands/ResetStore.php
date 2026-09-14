<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetStore extends Command
{
    protected $signature = 'store:reset {--password= : Contraseña del admin} {--force : Permitir correr fuera de producción}';

    protected $description = 'Vacía la base al estado de lanzamiento: solo queda admin@roma.club con la contraseña indicada.';

    public function handle(): int
    {
        if (! $this->option('force') && ! app()->environment('production')) {
            $this->error('Solo corré este comando en producción con --force.');

            return self::FAILURE;
        }

        $password = $this->option('password');
        if (! $password || strlen($password) < 8) {
            $this->error('Indicá una contraseña de al menos 8 caracteres con --password="...".');

            return self::FAILURE;
        }

        $adminEmail = 'admin@roma.club';

        $this->line('Borrando datos de negocio (pedidos, productos, usuarios, reseñas, etc.)…');

        $tables = [
            'order_items', 'favorites', 'reviews', 'coupons', 'customer_notes',
            'cart_items', 'orders', 'products', 'users',
        ];

        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        foreach ($tables as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                DB::table($table)->delete();
            }
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Admin',
                'email_verified_at' => now(),
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );

        if (! Hash::check($password, $admin->password)) {
            $admin->update([
                'password' => Hash::make($password),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]);
        }

        $this->info("Base limpia. Solo queda {$adminEmail}.");

        return self::SUCCESS;
    }
}
