<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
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

    private function apartado(string $expiresAt, int $qty = 1): Order
    {
        $product = Product::create([
            'name' => 'Artículo Test',
            'slug' => 'zapatilla-test-'.uniqid(),
            'brand' => 'Adidas',
            'category' => 'Urbano',
            'description' => 'Test',
            'price' => 100.0,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => 5],
            'active' => true,
        ]);

        $order = Order::create([
            'code' => 'TEST-'.uniqid(),
            'user_id' => User::factory()->create()->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 100.0 * $qty,
            'expires_at' => $expiresAt,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size' => '40',
            'qty' => $qty,
            'price' => 100.0,
        ]);

        return $order;
    }

    #[Test]
    public function el_panel_muestra_cuantos_apartados_vencidos_hay(): void
    {
        $this->actingAs($this->admin());

        $this->apartado(now()->subHour()->toDateTimeString(), 2);
        $this->apartado(now()->subDay()->toDateTimeString());
        $this->apartado(now()->addDay()->toDateTimeString());

        $this->get(route('admin.orders'))
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Orders')
                ->where('overdue.orders', 2)
                ->where('overdue.units', 3));
    }

    #[Test]
    public function el_panel_con_sin_vencidos_muestra_cero(): void
    {
        $this->actingAs($this->admin());

        $this->apartado(now()->addDay()->toDateTimeString());

        $this->get(route('admin.orders'))
            ->assertInertia(fn ($page) => $page
                ->where('overdue.orders', 0)
                ->where('overdue.units', 0));
    }
}
