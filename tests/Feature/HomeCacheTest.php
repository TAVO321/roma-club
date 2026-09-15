<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HomeCacheTest extends TestCase
{
    use RefreshDatabase;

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
    public function cachea_el_home_y_lo_invalida_al_crear_un_producto(): void
    {
        Cache::flush();

        $this->makeProduct(['40' => 2]);

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->where('stats.products', 1));

        $this->assertTrue(Cache::has('catalog.home.v5'));

        $this->makeProduct(['41' => 1]);

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page
                ->where('stats.products', 2));
    }
}
