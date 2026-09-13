<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CartLinesTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $sizes = ['40' => 5]): Product
    {
        return Product::create([
            'name' => 'Producto '.uniqid(),
            'slug' => 'producto-'.uniqid(),
            'price' => 50,
            'sizes' => $sizes,
            'active' => true,
        ]);
    }

    #[Test]
    public function agregar_el_mismo_producto_y_medida_no_duplica_la_linea_del_carrito(): void
    {
        $product = $this->makeProduct(['40' => 5]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '40', 'qty' => 1])
            ->assertSessionHas('success');
        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '40', 'qty' => 2])
            ->assertSessionHas('success');

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'size' => '40',
            'qty' => 3,
        ]);
    }

    #[Test]
    public function medidas_distintas_generan_lineas_separadas_del_mismo_producto(): void
    {
        $product = $this->makeProduct(['40' => 5, '41' => 5]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '40', 'qty' => 1]);
        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '41', 'qty' => 1]);

        $this->assertDatabaseCount('cart_items', 2);
    }
}
