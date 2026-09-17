<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CouponPublishingTest extends TestCase
{
    use RefreshDatabase;

    private function client(string $email = 'cliente@roma.club'): User
    {
        return User::factory()->create(['email' => $email]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeCoupon(array $data = []): Coupon
    {
        return Coupon::create([
            'code' => 'TEST'.strtoupper(substr(md5(uniqid()), 0, 4)),
            'type' => 'percent',
            'value' => 10,
            'active' => true,
            ...$data,
        ]);
    }

    #[Test]
    public function un_cupon_publico_se_muestra_en_mis_cupones_de_cualquier_cliente(): void
    {
        $coupon = $this->makeCoupon();
        $user = $this->client();

        $this->actingAs($user)
            ->get(route('my-coupons.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Cupones/Index')
                ->has('coupons', 1)
                ->where('coupons.0.code', $coupon->code)
                ->where('coupons.0.used_by_me', 0));
    }

    #[Test]
    public function un_cupon_restringido_solo_se_muestra_a_clientes_seleccionados(): void
    {
        $coupon = $this->makeCoupon();
        $selected = $this->client('seleccionado@roma.club');
        $coupon->users()->sync($selected->id);

        $this->actingAs($this->client('otro@roma.club'))
            ->get(route('my-coupons.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('coupons', 0));

        $this->actingAs($selected)
            ->get(route('my-coupons.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Cupones/Index')
                ->has('coupons', 1));
    }

    #[Test]
    public function un_cupon_vencido_o_pausado_no_se_muestra_al_cliente(): void
    {
        $this->makeCoupon(['active' => false]);
        $this->makeCoupon(['expires_at' => now()->subDay()]);
        $user = $this->client();

        $this->actingAs($user)
            ->get(route('my-coupons.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('coupons', 0));
    }

    #[Test]
    public function el_carrito_rechaza_un_cupon_restringido_para_un_cliente_no_seleccionado(): void
    {
        $coupon = $this->makeCoupon();
        $coupon->users()->sync($this->client('seleccionado@roma.club')->id);

        $user = $this->client('otro@roma.club');

        $this->actingAs($user)
            ->post(route('cart.coupon'), ['code' => $coupon->code])
            ->assertRedirect()
            ->assertSessionHas('error', 'Este cupón es solo para clientes seleccionados.');

        $this->assertFalse(session()->has('roma_coupon_code'));
    }

    #[Test]
    public function el_carrito_acepta_un_cupon_restringido_para_el_cliente_seleccionado(): void
    {
        $coupon = $this->makeCoupon();
        $selected = $this->client('seleccionado@roma.club');
        $coupon->users()->sync($selected->id);

        $this->actingAs($selected)
            ->post(route('cart.coupon'), ['code' => $coupon->code])
            ->assertRedirect()
            ->assertSessionHas('success', 'Cupón aplicado.');
    }

    #[Test]
    public function el_admin_publica_un_cupon_solo_para_ciertos_clientes_y_lo_sincroniza(): void
    {
        $a = $this->client('a@roma.club');
        $b = $this->client('b@roma.club');

        $this->actingAs($this->admin())
            ->post(route('admin.coupons.store'), [
                'code' => 'VIP25',
                'type' => 'percent',
                'value' => 25,
                'user_ids' => [$a->id],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $coupon = Coupon::where('code', 'VIP25')->firstOrFail();
        $this->assertSame([$a->id], $coupon->users()->pluck('user_id')->all());

        $this->actingAs($this->admin())
            ->patch(route('admin.coupons.update', $coupon), [
                'code' => 'VIP25',
                'type' => 'percent',
                'value' => 25,
                'user_ids' => [$a->id, $b->id],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $coupon->refresh();
        $this->assertSame([$a->id, $b->id], $coupon->users()->pluck('user_id')->all());
    }
}
