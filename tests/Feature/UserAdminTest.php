<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

        $user = User::create(['name' => 'Cliente', 'email' => 'cliente@roma.club', 'password' => bcrypt('x'), 'role' => 'cliente']);

        $this->patch(route('admin.users.update', $user), [
            'name' => 'Nuevo Nombre',
            'email' => 'cliente@roma.club',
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

        $userA = User::create(['name' => 'A', 'email' => 'a@roma.club', 'password' => bcrypt('x'), 'role' => 'cliente']);
        User::create(['name' => 'B', 'email' => 'b@roma.club', 'password' => bcrypt('x'), 'role' => 'cliente']);

        $this->patch(route('admin.users.update', $userA), [
            'name' => 'A',
            'email' => 'b@roma.club',
            'phone' => null,
            'role' => 'cliente',
        ])->assertSessionHasErrors('email');
    }

    #[Test]
    public function actualiza_la_contrasena_cuando_se_provee(): void
    {
        $this->actingAs($this->admin());

        $user = User::create(['name' => 'X', 'email' => 'x@roma.club', 'password' => bcrypt('vieja'), 'role' => 'cliente']);

        $this->patch(route('admin.users.update', $user), [
            'name' => 'X',
            'email' => 'x@roma.club',
            'phone' => null,
            'role' => 'cliente',
            'password' => 'nueva123',
        ])->assertRedirect();

        $user->refresh();

        $this->assertTrue(Hash::check('nueva123', $user->password));
    }

    #[Test]
    public function no_permite_autoeliminarse(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    #[Test]
    public function no_permite_eliminar_otro_administrador(): void
    {
        $admin = $this->admin();
        $otroAdmin = User::create(['name' => 'Admin2', 'email' => 'admin2@test.com', 'password' => bcrypt('x'), 'role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $otroAdmin))
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $otroAdmin->id]);
    }

    #[Test]
    public function eliminar_usuario_libera_stock_de_apartados(): void
    {
        $admin = $this->admin();

        $product = Product::create([
            'name' => 'Bota',
            'slug' => 'bota-'.uniqid(),
            'brand' => 'Crispi',
            'category' => 'Botas',
            'description' => 'Test',
            'price' => 700.0,
            'image' => '/img/test.jpg',
            'sizes' => ['41' => 3],
            'active' => true,
        ]);

        $user = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => bcrypt('x'), 'role' => 'cliente']);
        $order = Order::create([
            'code' => 'RC-'.uniqid(),
            'user_id' => $user->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 700.0,
            'expires_at' => now()->addDay(),
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => 'Bota',
            'size' => '41',
            'qty' => 2,
            'price' => 700.0,
        ]);

        $product->update(['sizes' => ['41' => 1]]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertSame(3, $product->fresh()->stockFor('41'));
    }
}
