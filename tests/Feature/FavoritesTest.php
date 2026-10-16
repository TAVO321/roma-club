<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FavoritesTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(string $slug): Product
    {
        return Product::create([
            'name' => 'Artículo Test',
            'slug' => 'favorito-'.uniqid().'-'.$slug,
            'brand' => 'Roma',
            'category' => 'Accesorios',
            'description' => 'Test',
            'price' => 90.0,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => 5],
            'active' => true,
        ]);
    }

    #[Test]
    public function el_usuario_logueado_agrega_y_quita_un_favorito(): void
    {
        $product = $this->makeProduct('a');
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('favorites.toggle', $product))
            ->assertOk()
            ->assertJson(['favorited' => true]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->post(route('favorites.toggle', $product))
            ->assertOk()
            ->assertJson(['favorited' => false]);

        $this->assertDatabaseCount('favorites', 0);
    }

    #[Test]
    public function el_usuario_no_aprobado_puede_guardar_favoritos(): void
    {
        $product = $this->makeProduct('f');
        $user = User::factory()->create(['is_approved' => false]);
        $this->actingAs($user);

        $this->post(route('favorites.toggle', $product))
            ->assertOk()
            ->assertJson(['favorited' => true]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    #[Test]
    public function el_usuario_no_logueado_recibe_401_para_guardar_favoritos(): void
    {
        $product = $this->makeProduct('b');

        $this->post(route('favorites.toggle', $product))
            ->assertStatus(401);

        $this->assertDatabaseCount('favorites', 0);
    }

    #[Test]
    public function la_pagina_de_favoritos_entrega_los_ids_guardados_del_usuario(): void
    {
        $a = $this->makeProduct('c');
        $b = $this->makeProduct('d');
        $user = User::factory()->create();
        Favorite::create(['user_id' => $user->id, 'product_id' => $a->id]);

        $this->actingAs($user);

        $this->get(route('favorites'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Favoritos')
                ->where('favorites', [$a->id]));

        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id, 'product_id' => $b->id]);
    }

    #[Test]
    public function borrar_el_producto_limpia_sus_favoritos(): void
    {
        $product = $this->makeProduct('e');
        $user = User::factory()->create();
        Favorite::create(['user_id' => $user->id, 'product_id' => $product->id]);

        $product->delete();

        $this->assertDatabaseCount('favorites', 0);
    }
}
