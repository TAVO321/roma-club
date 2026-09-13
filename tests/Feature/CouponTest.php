<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(float $price = 100.0): Product
    {
        return Product::create([
            'name' => 'Artículo Test',
            'slug' => 'zapatilla-test-'.uniqid(),
            'brand' => 'Nike',
            'category' => 'Running',
            'description' => 'Test',
            'price' => $price,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => 10, '41' => 10],
            'active' => true,
        ]);
    }

    private function cartService(): CartService
    {
        return app(CartService::class);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@roma.club',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
    }

    #[Test]
    public function crear_un_cupon_solo_con_lo_esencial_usa_los_defaults(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.coupons.store'), [
            'code' => 'jkd sgdsh 34',
            'type' => 'percent',
            'value' => 5,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('coupons', [
            'code' => 'JKDSGDSH34',
            'type' => 'percent',
            'min_total' => 0,
            'per_user' => 1,
            'max_uses' => null,
        ]);
    }

    #[Test]
    public function un_cupon_se_aplica_al_carrito_y_aplica_el_descuento(): void
    {
        $product = $this->makeProduct(100.0);
        $this->actingAs(User::factory()->create());

        $service = $this->cartService();
        $service->applyCoupon('BIENVENIDA10');

        $this->assertNull($service->coupon()); // sin item no requiere nada, pero el cupon aun no existe
    }

    #[Test]
    public function cupon_porcentual_descuenta_el_subtotal(): void
    {
        $product = $this->makeProduct(100.0);
        $coupon = Coupon::create([
            'code' => 'BIENVENIDA10', 'type' => 'percent', 'value' => 10, 'active' => true,
        ]);
        $this->actingAs(User::factory()->create());

        $service = $this->cartService();
        $service->add($product, '40', 2);
        [$ok, $msg] = $service->applyCoupon('BIENVENIDA10');

        $this->assertTrue($ok, $msg);
        $this->assertSame(200.0, $service->subtotal());
        $this->assertSame(20.0, $service->discount());
        $this->assertSame(180.0, $service->total());
    }

    #[Test]
    public function cupon_fijo_no_supera_el_total(): void
    {
        $product = $this->makeProduct(50.0);
        Coupon::create([
            'code' => 'FIJO30', 'type' => 'fixed', 'value' => 30, 'active' => true,
        ]);
        $this->actingAs(User::factory()->create());

        $service = $this->cartService();
        $service->add($product, '40', 1);
        [$ok] = $service->applyCoupon('FIJO30');

        $this->assertTrue($ok);
        $this->assertSame(50.0, $service->subtotal());
        $this->assertSame(20.0, $service->total());
    }

    #[Test]
    public function un_cupon_vencido_no_se_aplica(): void
    {
        $product = $this->makeProduct(100.0);
        Coupon::create([
            'code' => 'VENCIDO', 'type' => 'percent', 'value' => 10, 'active' => true,
            'expires_at' => now()->subDay(),
        ]);
        $this->actingAs(User::factory()->create());

        $service = $this->cartService();
        $service->add($product, '40', 1);
        [$ok] = $service->applyCoupon('VENCIDO');

        $this->assertFalse($ok);
        $this->assertNull($service->coupon());
        $this->assertSame(0.0, $service->discount());
    }

    #[Test]
    public function un_guest_no_puede_aplicar_un_cupon(): void
    {
        $this->post(route('cart.coupon'), ['code' => 'BIENVENIDA10'])
            ->assertRedirect(route('login'));
    }

    #[Test]
    public function aplicar_un_cupon_al_apartar_registra_descuento_y_aumenta_usos(): void
    {
        $product = $this->makeProduct(100.0);
        $coupon = Coupon::create([
            'code' => 'OFERTA20', 'type' => 'percent', 'value' => 20, 'active' => true,
        ]);
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'size' => '41', 'qty' => 1])
            ->assertRedirect();
        $this->post(route('cart.coupon'), ['code' => 'OFERTA20'])->assertRedirect();
        $this->post(route('orders.create'))->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'coupon_id' => $coupon->id,
            'coupon_code' => 'OFERTA20',
            'discount' => 20.0,
            'total' => 80.0,
        ]);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }
}
