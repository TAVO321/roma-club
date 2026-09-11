<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CartOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        return Product::create([
            'name' => 'Artículo Test',
            'slug' => 'zapatilla-test-'.uniqid(),
            'brand' => 'Reebook',
            'category' => 'Running',
            'description' => 'Test',
            'price' => 90.0,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => 5],
            'active' => true,
        ]);
    }

    #[Test]
    public function un_guest_no_puede_modificar_items_de_otro_carrito_guest(): void
    {
        $product = $this->makeProduct();
        $foreign = CartItem::create([
            'token' => 'token-ajeno',
            'product_id' => $product->id,
            'qty' => 1,
        ]);

        $this->withSession(['roma_cart_token' => 'mi-token'])
            ->patch(route('cart.update', $foreign), ['qty' => 3])
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', ['id' => $foreign->id, 'qty' => 1]);
    }

    #[Test]
    public function un_guest_no_puede_eliminar_items_de_otro_carrito_guest(): void
    {
        $product = $this->makeProduct();
        $foreign = CartItem::create([
            'token' => 'token-ajeno',
            'product_id' => $product->id,
            'qty' => 1,
        ]);

        $this->withSession(['roma_cart_token' => 'mi-token'])
            ->delete(route('cart.destroy', $foreign))
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', ['id' => $foreign->id]);
    }

    #[Test]
    public function un_guest_puede_modificar_sus_propios_items(): void
    {
        $product = $this->makeProduct();
        $mine = CartItem::create([
            'token' => 'mi-token',
            'product_id' => $product->id,
            'qty' => 1,
        ]);

        $this->withSession(['roma_cart_token' => 'mi-token'])
            ->patch(route('cart.update', $mine), ['qty' => 2])
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', ['id' => $mine->id, 'qty' => 2]);
    }

    #[Test]
    public function un_usuario_no_puede_modificar_items_de_otro_usuario(): void
    {
        $product = $this->makeProduct();
        $foreign = CartItem::create([
            'user_id' => User::factory()->create()->id,
            'product_id' => $product->id,
            'qty' => 1,
        ]);

        $this->actingAs(User::factory()->create())
            ->patch(route('cart.update', $foreign), ['qty' => 4])
            ->assertForbidden();
    }
}
