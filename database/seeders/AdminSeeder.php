<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@roma.club'],
            [
                'name' => 'Admin Roma',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'cliente@roma.club'],
            [
                'name' => 'Cliente Demo',
                'password' => Hash::make('cliente123'),
                'role' => 'client',
            ]
        );
    }
}
