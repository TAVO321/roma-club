<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RequireApprovalTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'Tu cuenta está pendiente de aprobación.';

    private function pendingUser(): User
    {
        return User::factory()->create(['is_approved' => false]);
    }

    private function makeProduct(string $slug): Product
    {
        return Product::create([
            'name' => 'Artículo Test',
            'slug' => 'aprobacion-'.uniqid().'-'.$slug,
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
    public function el_usuario_no_aprobado_no_puede_ver_sus_apartados(): void
    {
        $this->actingAs($this->pendingUser())
            ->get(route('orders.mine'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', self::MESSAGE);
    }

    #[Test]
    public function el_usuario_no_aprobado_no_puede_crear_un_apartado(): void
    {
        $this->actingAs($this->pendingUser())
            ->post(route('orders.create'), ['notes' => 'Quiero el 38'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', self::MESSAGE);

        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function el_usuario_no_aprobado_no_puede_dejar_una_resena(): void
    {
        $product = $this->makeProduct('a');

        $this->actingAs($this->pendingUser())
            ->post(route('reviews.store', $product), ['rating' => 5, 'comment' => 'Genial'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', self::MESSAGE);

        $this->assertDatabaseCount('reviews', 0);
    }

    #[Test]
    public function el_usuario_no_aprobado_no_puede_aplicar_un_cupon(): void
    {
        $this->actingAs($this->pendingUser())
            ->post(route('cart.coupon'), ['code' => 'BIENVENIDA10'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', self::MESSAGE);
    }

    #[Test]
    public function el_usuario_no_aprobado_no_puede_ver_sus_cupones_ni_su_perfil(): void
    {
        $user = $this->pendingUser();

        $this->actingAs($user)
            ->get(route('my-coupons.index'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', self::MESSAGE);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', self::MESSAGE);
    }

    #[Test]
    public function el_usuario_aprobado_puede_ver_sus_apartados(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('orders.mine'))
            ->assertOk();
    }

    #[Test]
    public function un_admin_sin_bandera_de_aprobacion_igual_accede(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => false]);

        $this->actingAs($admin)
            ->get(route('orders.mine'))
            ->assertOk();
    }

    #[Test]
    public function el_usuario_no_aprobado_si_puede_guardar_favoritos(): void
    {
        $product = $this->makeProduct('b');

        $this->actingAs($this->pendingUser())
            ->post(route('favorites.toggle', $product))
            ->assertOk()
            ->assertJson(['favorited' => true]);
    }
}
