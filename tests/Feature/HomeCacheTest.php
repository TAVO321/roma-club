<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\CatalogCache;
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

        $this->assertTrue(Cache::has(CatalogCache::HOME_CACHE_KEY));

        $this->makeProduct(['41' => 1]);

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page
                ->where('stats.products', 2));
    }

    #[Test]
    public function limita_destacados_y_novedades_a_cuatro_productos(): void
    {
        Cache::flush();

        foreach (range(1, 5) as $i) {
            Product::create([
                'name' => "Artículo {$i}",
                'slug' => 'producto-'.$i.'-'.uniqid(),
                'price' => 50,
                'sizes' => ['40' => 1],
                'active' => true,
                'featured' => true,
            ]);
        }

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->has('featured', 4)
                ->has('latest', 4));
    }
}
