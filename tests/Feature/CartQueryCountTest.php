<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CartQueryCountTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $sizes = ['40' => 5]): Product
    {
        return Product::create([
            'name' => 'Producto '.uniqid(),
            'slug' => 'producto-'.uniqid(),
            'brand' => 'Nike',
            'price' => 50,
            'sizes' => $sizes,
            'active' => true,
        ]);
    }

    #[Test]
    public function la_pagina_del_carrito_no_repite_queries_de_items_ni_cupones(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('cart.store'), ['product_id' => $this->makeProduct()->id, 'size' => '40', 'qty' => 1])
            ->assertSessionHas('success');
        $this->actingAs($user)
            ->post(route('cart.store'), ['product_id' => $this->makeProduct(['41' => 5])->id, 'size' => '41', 'qty' => 1])
            ->assertSessionHas('success');

        DB::enableQueryLog();
        $response = $this->actingAs($user)->get(route('cart.index'));
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();

        $this->assertLessThanOrEqual(14, $queries, "El carrito disparó {$queries} queries; se esperaba una sola pasada de items/cupón.");
    }
}
