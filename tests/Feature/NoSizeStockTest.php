<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\ApartadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NoSizeStockTest extends TestCase
{
    use RefreshDatabase;

    private function makeNoSizeProduct(int $stock = 5): Product
    {
        return Product::create([
            'name' => 'Artículo sin medida',
            'slug' => 'sin-medida-'.uniqid(),
            'brand' => 'Roma',
            'category' => 'Accesorios',
            'description' => 'Test',
            'price' => 100.0,
            'image' => '/img/test.jpg',
            'sizes' => ['' => $stock],
            'active' => true,
        ]);
    }

    #[Test]
    public function apartar_un_producto_sin_medida_descuenta_el_stock_general(): void
    {
        $product = $this->makeNoSizeProduct(5);
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '', 'qty' => 2])
            ->assertRedirect();
        $this->post(route('orders.create'))->assertRedirect();

        $this->assertSame(3, $product->fresh()->stockFor(''));
        $this->assertSame(3, $product->fresh()->totalStock());

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'size' => null,
            'qty' => 2,
        ]);
    }

    #[Test]
    public function apartar_mas_unidades_sin_medida_de_las_disponibles_se_rechaza(): void
    {
        $product = $this->makeNoSizeProduct(2);
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '', 'qty' => 3])
            ->assertRedirect();
        $this->post(route('orders.create'))
            ->assertRedirect(route('cart.index'));

        $this->assertSame(2, $product->fresh()->stockFor(''));
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function si_el_stock_se_agota_entre_el_carrito_y_el_checkout_el_apartado_se_cancela(): void
    {
        $product = $this->makeNoSizeProduct(2);
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '', 'qty' => 2])
            ->assertRedirect();

        $sizes = $product->sizes;
        $sizes[''] = 1;
        $product->update(['sizes' => $sizes]);

        $this->post(route('orders.create'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', fn (string $msg) => str_contains($msg, 'Stock insuficiente'));

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(1, $product->fresh()->stockFor(''));
    }

    #[Test]
    public function cancelar_un_apartado_sin_medida_devuelve_el_stock(): void
    {
        $product = $this->makeNoSizeProduct(5);
        $sizes = $product->sizes;
        $sizes[''] -= 2;
        $product->update(['sizes' => $sizes]);

        $user = User::factory()->create();
        $order = Order::create([
            'code' => 'TEST-'.uniqid(),
            'user_id' => $user->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 200.0,
            'expires_at' => now()->addDay(),
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size' => '',
            'qty' => 2,
            'price' => 100.0,
        ]);
        $this->actingAs($user);

        $this->assertSame(3, $product->fresh()->stockFor(''));

        $this->delete(route('orders.cancel', $order))->assertRedirect();

        $this->assertSame(Order::STATUS_CANCELADO, $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stockFor(''));
    }

    #[Test]
    public function agregar_al_carrito_sin_enviar_el_campo_medida_se_trata_como_sin_medida(): void
    {
        $product = $this->makeNoSizeProduct(5);
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '', 'qty' => 1])
            ->assertSessionHas('success');

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 2])
            ->assertSessionHas('success');

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'size' => null,
            'qty' => 3,
        ]);
    }

    #[Test]
    public function expirar_un_apartado_sin_medida_libera_el_stock(): void
    {
        $product = $this->makeNoSizeProduct(5);
        $sizes = $product->sizes;
        $sizes[''] -= 4;
        $product->update(['sizes' => $sizes]);

        $user = User::factory()->create();
        $order = Order::create([
            'code' => 'TEST-'.uniqid(),
            'user_id' => $user->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 400.0,
            'expires_at' => now()->subHour(),
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size' => '',
            'qty' => 4,
            'price' => 100.0,
        ]);

        $expired = app(ApartadoService::class)->expireOverdue();

        $this->assertSame(1, $expired);
        $this->assertSame(Order::STATUS_EXPIRADO, $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stockFor(''));
    }
}
