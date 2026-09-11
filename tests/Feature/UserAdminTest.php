<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@roma.club',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
    }

    #[Test]
    public function la_pagina_de_usuarios_lista_clientes_y_administradores(): void
    {
        $admin = $this->admin();
        User::create(['name' => 'Cliente Uno', 'email' => 'cliente@uno.com', 'password' => bcrypt('x'), 'role' => 'cliente']);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Users')
                ->has('users.data', 2));
    }

    #[Test]
    public function actualiza_nombre_email_telefono_y_rol(): void
    {
        $this->actingAs($this->admin());

        $user = User::create(['name' => 'Cliente', 'email' => 'cliente@test.com', 'password' => bcrypt('x'), 'role' => 'cliente']);

        $this->patch(route('admin.users.update', $user), [
            'name' => 'Nuevo Nombre',
            'email' => 'cliente@test.com',
            'phone' => '1155550000',
            'role' => 'admin',
        ])->assertRedirect();

        $user->refresh();

        $this->assertSame('Nuevo Nombre', $user->name);
        $this->assertSame('1155550000', $user->phone);
        $this->assertTrue($user->isAdmin());
    }

    #[Test]
    public function no_actualiza_con_email_de_otro_usuario(): void
    {
        $this->actingAs($this->admin());

        $userA = User::create(['name' => 'A', 'email' => 'a@test.com', 'password' => bcrypt('x'), 'role' => 'cliente']);
        User::create(['name' => 'B', 'email' => 'b@test.com', 'password' => bcrypt('x'), 'role' => 'cliente']);

        $this->patch(route('admin.users.update', $userA), [
            'name' => 'A',
            'email' => 'b@test.com',
            'phone' => null,
            'role' => 'cliente',
        ])->assertSessionHasErrors('email');
    }
}
