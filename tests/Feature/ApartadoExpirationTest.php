<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\ApartadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApartadoExpirationTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock = 5): Product
    {
        return Product::create([
            'name' => 'Artículo Test',
            'slug' => 'zapatilla-test-'.uniqid(),
            'brand' => 'Adidas',
            'category' => 'Urbano',
            'description' => 'Test',
            'price' => 100.0,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => $stock, '41' => $stock],
            'active' => true,
        ]);
    }

    private function makeApartado(Product $product, ?string $expiresAt): Order
    {
        $user = User::factory()->create();
        $sizes = $product->sizes;
        $sizes['40'] -= 1;
        $product->update(['sizes' => $sizes]);

        $order = Order::create([
            'code' => 'TEST-'.uniqid(),
            'user_id' => $user->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 100.0,
            'expires_at' => $expiresAt,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size' => '40',
            'qty' => 1,
            'price' => 100.0,
        ]);

        return $order;
    }

    #[Test]
    public function expira_apartados_vencidos_y_libera_el_stock(): void
    {
        $product = $this->makeProduct(5);
        $order = $this->makeApartado($product, now()->subHour());

        $expired = app(ApartadoService::class)->expireOverdue();

        $this->assertSame(1, $expired);
        $this->assertSame(Order::STATUS_EXPIRADO, $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stockFor('40'));
    }

    #[Test]
    public function no_expira_apartados_aun_no_vencidos(): void
    {
        $product = $this->makeProduct(5);
        $order = $this->makeApartado($product, now()->addDay());

        $expired = app(ApartadoService::class)->expireOverdue();

        $this->assertSame(0, $expired);
        $this->assertSame(Order::STATUS_APARTADO, $order->fresh()->status);
    }

    #[Test]
    public function renovar_un_apartado_activo_extiende_48_horas(): void
    {
        $product = $this->makeProduct(5);
        $order = $this->makeApartado($product, now()->addHours(10));

        $renewed = app(ApartadoService::class)->renew($order, 2);

        $this->assertTrue($renewed);
        $this->assertGreaterThan(now()->addHours(40), $order->fresh()->expires_at);
        $this->assertSame(Order::STATUS_APARTADO, $order->fresh()->status);
    }

    #[Test]
    public function no_se_renueva_un_apartado_cancelado(): void
    {
        $product = $this->makeProduct(5);
        $order = $this->makeApartado($product, now()->addHours(10));
        $order->update(['status' => Order::STATUS_CANCELADO]);

        $renewed = app(ApartadoService::class)->renew($order, 2);

        $this->assertFalse($renewed);
    }

    #[Test]
    public function expirar_dos_veces_no_duplica_el_stock_liberado(): void
    {
        $product = $this->makeProduct(5);
        $this->makeApartado($product, now()->subHour());
        $service = app(ApartadoService::class);

        $this->assertSame(1, $service->expireOverdue());
        $this->assertSame(5, $product->fresh()->stockFor('40'));

        $this->assertSame(0, $service->expireOverdue());
        $this->assertSame(5, $product->fresh()->stockFor('40'));
    }

    #[Test]
    public function expirar_dos_apartados_del_mismo_producto_libera_todo_el_stock(): void
    {
        $product = $this->makeProduct(5);
        $this->makeApartado($product, now()->subHour());
        $this->makeApartado($product->fresh(), now()->subHour());

        $this->assertSame(2, app(ApartadoService::class)->expireOverdue());
        $this->assertSame(5, $product->fresh()->stockFor('40'));
    }

    #[Test]
    public function devuelve_el_stock_aunque_la_medida_ya_no_exista_y_lo_registra(): void
    {
        Log::spy();

        $product = $this->makeProduct(5);
        $this->makeApartado($product, now()->subHour());

        // Mientras el apartado sigue activo, el admin elimina la medida retenida.
        $product->update(['sizes' => ['41' => 5]]);

        $expired = app(ApartadoService::class)->expireOverdue();

        $this->assertSame(1, $expired);
        $this->assertSame(1, $product->fresh()->stockFor('40'));
        Log::shouldHaveReceived('warning')->once();
    }

    #[Test]
    public function cancelar_un_apartado_ya_expirado_no_vuelve_a_liberar_stock(): void
    {
        $product = $this->makeProduct(5);
        $order = $this->makeApartado($product, now()->subHour());

        app(ApartadoService::class)->expireOverdue();
        $this->assertSame(5, $product->fresh()->stockFor('40'));

        $this->actingAs($order->user)
            ->delete(route('orders.cancel', $order))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(5, $product->fresh()->stockFor('40'));
    }
}
