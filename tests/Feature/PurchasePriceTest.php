<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PurchasePriceTest extends TestCase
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
    public function el_admin_puede_guardar_y_editar_el_precio_de_compra(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.products.store'), [
            'name' => 'Zapatilla de prueba',
            'price' => 100,
            'purchase_price' => 60,
            'sizes' => ['' => 5],
        ])->assertRedirect();

        $product = Product::where('name', 'Zapatilla de prueba')->firstOrFail();
        $this->assertSame('60.00', $product->purchase_price);

        $this->patch(route('admin.products.update', $product), [
            'name' => 'Zapatilla de prueba',
            'price' => 100,
            'purchase_price' => 70,
            'sizes' => ['' => 5],
        ])->assertRedirect();

        $this->assertSame('70.00', $product->fresh()->purchase_price);

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/ProductForm')
                ->where('product.purchase_price', '70.00'));

        $this->get(route('admin.products'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Products')
                ->where('products.data.0.purchase_price', '70.00'));
    }

    #[Test]
    public function el_precio_de_compra_no_se_expone_en_la_tienda_ni_en_el_modelo_publico(): void
    {
        $product = Product::create([
            'name' => 'Zapatilla oculta',
            'slug' => 'zapatilla-oculta-'.uniqid(),
            'price' => 100,
            'purchase_price' => 60,
            'sizes' => ['' => 5],
            'active' => true,
        ]);

        $this->assertArrayNotHasKey('purchase_price', $product->toArray());

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Show')
                ->missing('product.purchase_price'));
    }

    #[Test]
    public function el_precio_de_compra_no_puede_ser_negativo(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.products.store'), [
            'name' => 'Producto inválido',
            'price' => 100,
            'purchase_price' => -5,
            'sizes' => ['' => 1],
        ])->assertSessionHasErrors('purchase_price');
    }

    #[Test]
    public function el_reporte_calcula_costo_y_ganancia_de_lo_vendido(): void
    {
        $this->actingAs($this->admin());

        $product = Product::create([
            'name' => 'Producto con costo',
            'slug' => 'producto-con-costo-'.uniqid(),
            'price' => 100,
            'purchase_price' => 60,
            'sizes' => ['' => 10],
            'active' => true,
        ]);

        $user = User::factory()->create();
        $order = Order::create([
            'code' => 'GAN-'.uniqid(),
            'user_id' => $user->id,
            'status' => Order::STATUS_ENTREGADO,
            'total' => 200,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size' => '',
            'qty' => 2,
            'price' => 100,
        ]);

        $month = now()->format('Y-m');

        $this->get(route('admin.report', ['month' => $month]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Report')
                ->where('summary.soldCost', 120)
                ->where('summary.soldProfit', 80)
                ->where('summary.soldMargin', 40)
                ->where('topSold.0.cost', 120)
                ->where('topSold.0.profit', 80));

        $response = $this->get(route('admin.report.export', ['month' => $month]))
            ->assertOk()
            ->assertDownload('roma-club-reporte-'.$month.'.csv');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Costo de lo vendido', $csv);
        $this->assertStringContainsString('Ganancia estimada', $csv);
        $this->assertStringContainsString('"Producto con costo",2,200,120,80,40', $csv);
    }
}
