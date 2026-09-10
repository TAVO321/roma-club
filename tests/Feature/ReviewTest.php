<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        return Product::create([
            'name' => 'Zapatilla Test',
            'slug' => 'zapatilla-test-'.uniqid(),
            'brand' => 'Reebook',
            'category' => 'Running',
            'gender' => 'unisex',
            'description' => 'Test',
            'price' => 90.0,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => 5, '41' => 5],
            'active' => true,
        ]);
    }

    #[Test]
    public function un_cliente_publica_una_resena_pendiente_de_moderacion(): void
    {
        $product = $this->makeProduct();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $product), [
            'rating' => 5,
            'comment' => 'Excelente calidad',
        ])->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'rating' => 5,
            'comment' => 'Excelente calidad',
            'approved' => false,
        ]);
    }

    #[Test]
    public function no_se_puede_reseñar_dos_veces_el_mismo_calzado(): void
    {
        $product = $this->makeProduct();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $product), ['rating' => 4]);
        $this->actingAs($user)->post(route('reviews.store', $product), ['rating' => 3]);

        $this->assertSame(1, Review::where('product_id', $product->id)->where('user_id', $user->id)->count());
    }

    #[Test]
    public function solo_las_reseñas_aprobadas_se_ven_en_la_ficha(): void
    {
        $product = $this->makeProduct();
        Review::create(['product_id' => $product->id, 'user_id' => User::factory()->create()->id, 'rating' => 5, 'approved' => true]);
        Review::create(['product_id' => $product->id, 'user_id' => User::factory()->create()->id, 'rating' => 1, 'approved' => false]);

        $response = $this->get(route('products.show', $product->slug));
        $response->assertOk();

        $response->assertInertia(fn ($page) => $page
            ->component('Catalog/Show')
            ->where('reviewStats.count', 1)
            ->has('reviews', 1));
    }

    #[Test]
    public function el_admin_puede_aprobar_una_resena(): void
    {
        $product = $this->makeProduct();
        $review = Review::create(['product_id' => $product->id, 'user_id' => User::factory()->create()->id, 'rating' => 5, 'approved' => false]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->patch(route('admin.reviews.toggle', $review->id))->assertRedirect();

        $this->assertTrue($review->fresh()->approved);
    }
}
