<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FavoritesApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function devuelve_los_productos_pedidos_por_ids(): void
    {
        $a = $this->makeProduct('zzz-'.uniqid());
        $b = $this->makeProduct('aaa-'.uniqid());

        $response = $this->get('/api/favoritos?ids='.$a->id.','.$b->id);

        $response->assertOk()
            ->assertJsonCount(2, 'products');
    }

    #[Test]
    public function ignora_ids_invalidos_y_limita_a_50(): void
    {
        $valid = collect(range(1, 55))->map(fn () => $this->makeProduct(uniqid()));
        $allIds = $valid->pluck('id')->push(-5, 0, 'abc')->implode(',');

        $response = $this->get('/api/favoritos?ids='.$allIds);

        $response->assertOk()
            ->assertJsonCount(50, 'products');
    }

    private function makeProduct(string $slug): Product
    {
        return Product::create([
            'name' => 'Artículo Test',
            'slug' => 'zapatilla-'.$slug,
            'brand' => 'Reebook',
            'category' => 'Running',
            'description' => 'Test',
            'price' => 90.0,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => 5],
            'active' => true,
        ]);
    }
}
