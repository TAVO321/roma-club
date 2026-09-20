<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StorefrontStockTest extends TestCase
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

    private function makeProduct(array $sizes): Product
    {
        return Product::create([
            'name' => 'Artículo Test',
            'slug' => 'producto-'.uniqid(),
            'price' => 50,
            'sizes' => $sizes,
            'active' => true,
        ]);
    }

    #[Test]
    public function oculta_los_productos_sin_stock_del_catalogo(): void
    {
        $withStock = $this->makeProduct(['1 un' => 3]);
        $zero = $this->makeProduct(['1 un' => 0]);

        $available = Product::available()->pluck('id');

        $this->assertTrue($available->contains($withStock->id));
        $this->assertFalse($available->contains($zero->id));
    }

    #[Test]
    public function conserva_los_productos_sin_stock_en_el_panel_admin(): void
    {
        $this->actingAs($this->admin());

        $zero = $this->makeProduct(['1 un' => 0]);

        $this->get(route('admin.products'))->assertOk();
        $this->get(route('admin.products.edit', $zero))->assertOk();
    }

    #[Test]
    public function el_panel_muestra_los_productos_en_stock_0(): void
    {
        $this->actingAs($this->admin());

        $zero = $this->makeProduct(['40' => 0]);
        $this->makeProduct(['40' => 3]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard')
                ->has('outOfStock', 1)
                ->where('outOfStock.0.id', $zero->id));
    }

    #[Test]
    public function abre_la_ficha_de_un_producto_agotado_marcandolo_como_tal(): void
    {
        $zero = $this->makeProduct(['1 un' => 0]);

        $this->get('/catalogo/'.$zero->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Show')
                ->where('state', 'soldout'));
    }

    #[Test]
    public function marca_como_apartado_un_producto_con_todo_el_stock_reservado(): void
    {
        $product = $this->makeProduct(['1 un' => 0]);

        $order = Order::create([
            'code' => 'TEST-'.uniqid(),
            'user_id' => User::factory()->create()->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 50,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 1,
            'price' => 50,
        ]);

        $this->get('/catalogo/'.$product->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Show')
                ->where('state', 'reserved'));
    }

    #[Test]
    public function la_home_lista_los_agotados_al_final(): void
    {
        $this->makeProduct(['40' => 0]);

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->has('soldOut', 1)
                ->where('soldOut.0.state', 'soldout'));
    }

    #[Test]
    public function la_home_no_lista_apartados_en_agotados(): void
    {
        $product = $this->makeProduct(['40' => 0]);

        $order = Order::create([
            'code' => 'TEST-'.uniqid(),
            'user_id' => User::factory()->create()->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 50,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 1,
            'price' => 50,
        ]);

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->has('soldOut', 0));
    }

    #[Test]
    public function el_catalogo_incluye_productos_apartados_y_agotados_marcados(): void
    {
        $available = $this->makeProduct(['40' => 3]);
        $soldOut = $this->makeProduct(['41' => 0]);

        $reservedProduct = $this->makeProduct(['42' => 0]);
        $order = Order::create([
            'code' => 'TEST-'.uniqid(),
            'user_id' => User::factory()->create()->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 50,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $reservedProduct->id,
            'product_name' => $reservedProduct->name,
            'qty' => 1,
            'price' => 50,
        ]);

        $this->get(route('products.index'))
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Index')
                ->has('products.data', 3)
                ->where('products.data.0.state', 'available')
                ->where('products.data.1.state', fn ($state) => in_array($state, ['reserved', 'soldout'], true))
                ->where('products.data.2.state', fn ($state) => in_array($state, ['reserved', 'soldout'], true)));
    }

    #[Test]
    public function la_pagina_agotados_muestra_solo_productos_sin_stock_ni_apartados(): void
    {
        $soldOut = $this->makeProduct(['41' => 0]);

        $reservedProduct = $this->makeProduct(['42' => 0]);
        $order = Order::create([
            'code' => 'TEST-'.uniqid(),
            'user_id' => User::factory()->create()->id,
            'status' => Order::STATUS_APARTADO,
            'total' => 50,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $reservedProduct->id,
            'product_name' => $reservedProduct->name,
            'qty' => 1,
            'price' => 50,
        ]);

        $this->get(route('sold-out'))
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/SoldOut')
                ->has('products.data', 1)
                ->where('products.data.0.id', $soldOut->id)
                ->where('products.data.0.state', 'soldout'));
    }

    #[Test]
    public function recarga_stock_sin_tocar_el_reporte(): void
    {
        $this->actingAs($this->admin());

        $product = $this->makeProduct(['40' => 5]);

        $this->post(route('admin.products.restock', $product), [
            'stocks' => [
                ['size' => '40', 'qty' => 3],
                ['size' => '41', 'qty' => 2],
            ],
        ])->assertRedirect();

        $fresh = $product->fresh();
        $this->assertSame(8, $fresh->stockFor('40'));
        $this->assertSame(2, $fresh->stockFor('41'));
        $this->assertSame(10, $fresh->stock_total);
        $this->assertSame(0, Order::count());
    }

    #[Test]
    public function recarga_stock_rechaza_cantidades_invalidas(): void
    {
        $this->actingAs($this->admin());

        $product = $this->makeProduct(['40' => 5]);

        $this->post(route('admin.products.restock', $product), [
            'stocks' => [['size' => '40', 'qty' => 0]],
        ])->assertSessionHasErrors('stocks.0.qty');

        $this->assertSame(5, $product->fresh()->stockFor('40'));
    }

    #[Test]
    public function recarga_stock_general_sin_medida(): void
    {
        $this->actingAs($this->admin());

        $product = $this->makeProduct([]);

        $this->post(route('admin.products.restock', $product), [
            'stocks' => [['size' => '', 'qty' => 5]],
        ])->assertRedirect();

        $this->assertSame(['' => 5], $product->fresh()->sizes);
        $this->assertSame(5, $product->fresh()->stock_total);
    }

    #[Test]
    public function no_se_puede_agregar_mas_cantidad_de_la_medida_disponible(): void
    {
        $product = $this->makeProduct(['1 un' => 3]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'size' => '1 un',
            'qty' => 5,
        ])->assertSessionHas('error');

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'size' => '1 un',
            'qty' => 3,
        ])->assertSessionHas('success');
    }

    #[Test]
    public function filtra_productos_por_talla_disponible(): void
    {
        $talla40 = $this->makeProduct(['40' => 2, '41' => 0]);
        $this->makeProduct(['41' => 3]);
        $this->makeProduct(['XS' => 2]);

        $this->get(route('products.index', ['size' => '40']))
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Index')
                ->has('products.data', 1)
                ->where('products.data.0.id', $talla40->id));
    }

    #[Test]
    public function las_tallas_del_filtro_incluyen_ninos_y_adultos(): void
    {
        $this->makeProduct(['40' => 2]);

        $this->get(route('products.index'))
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Index')
                ->where('sizes', fn ($sizes) => $sizes->contains('18')
                    && $sizes->contains('28')
                    && $sizes->contains('40')
                    && $sizes->contains('47')));
    }

    #[Test]
    public function el_tope_sin_medida_usa_el_stock_total(): void
    {
        $product = $this->makeProduct(['S' => 2, 'L' => 3]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'size' => null,
            'qty' => 6,
        ])->assertSessionHas('error');

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'size' => null,
            'qty' => 5,
        ])->assertSessionHas('success');
    }
}
