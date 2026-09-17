<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

    #[Test]
    public function las_tarjetas_incluyen_la_variante_webp_para_cards_ligeras(): void
    {
        $a = $this->makeProduct(uniqid());

        $response = $this->get('/api/favoritos?ids='.$a->id);

        $response->assertOk()
            ->assertJsonPath('products.0.image_webp', '/img/test.jpg');
    }

    #[Test]
    public function recientes_preserva_el_orden_pedido(): void
    {
        $a = $this->makeProduct('zzz-reciente');
        $b = $this->makeProduct('aaa-reciente');

        $response = $this->get('/api/recientes?ids='.$a->id.','.$b->id);

        $response->assertOk()
            ->assertJsonCount(2, 'products')
            ->assertJsonPath('products.0.id', $a->id)
            ->assertJsonPath('products.1.id', $b->id)
            ->assertJsonPath('products.0.image_webp', '/img/test.jpg');
    }

    #[Test]
    public function resuelve_las_variantes_remotas_en_un_solo_pool_y_no_repite_heads(): void
    {
        Http::fake([
            'fls-bucket.laravel.cloud/*' => Http::response(''),
        ]);

        $ids = collect(range(1, 3))
            ->map(fn () => $this->makeRemoteProduct())
            ->pluck('id')
            ->implode(',');

        $this->get('/api/favoritos?ids='.$ids)
            ->assertOk()
            ->assertJsonCount(3, 'products');

        // Un HEAD por imagen (en un único pool); las tarjetas ya van a caché.
        Http::assertSentCount(3);
    }

    private function makeRemoteProduct(): Product
    {
        return Product::create([
            'name' => 'Artículo Remoto',
            'slug' => 'zapatilla-remota-'.uniqid(),
            'brand' => 'Reebook',
            'category' => 'Running',
            'description' => 'Test',
            'price' => 90.0,
            'image' => 'https://fls-bucket.laravel.cloud/productos/producto-'.uniqid().'.jpg',
            'sizes' => ['40' => 5],
            'active' => true,
        ]);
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
