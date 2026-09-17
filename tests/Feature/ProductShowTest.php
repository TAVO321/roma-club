<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductShowTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function la_ficha_envia_el_icono_de_la_categoria_principal(): void
    {
        $category = Category::create([
            'name' => 'Trail running',
            'icon' => '/storage/iconos/trail.jpg',
        ]);

        $product = Product::create([
            'name' => 'Shadow 3.0',
            'slug' => 'shadow-test-'.uniqid(),
            'category_id' => $category->id,
            'description' => 'Test',
            'price' => 120,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => 5],
            'active' => true,
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Show')
                ->where('product.category', 'Trail running')
                ->where('product.category_icon', '/storage/iconos/trail.jpg'));
    }

    #[Test]
    public function abre_la_ficha_de_un_producto_sin_imagen(): void
    {
        $product = Product::create([
            'name' => 'Sin foto',
            'slug' => 'sin-foto-'.uniqid(),
            'description' => 'Test',
            'price' => 50,
            'image' => null,
            'sizes' => ['40' => 5],
            'active' => true,
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Show')
                ->where('product.image', null));
    }
}
