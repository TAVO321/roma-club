<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StockAlertTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        return Product::create([
            'name' => 'Zapatilla Test',
            'slug' => 'zapatilla-test-'.uniqid(),
            'brand' => 'Puma',
            'category' => 'Urbano',
            'gender' => 'unisex',
            'description' => 'Test',
            'price' => 80.0,
            'image' => '/img/test.jpg',
            'sizes' => ['40' => 0, '41' => 3],
            'active' => true,
        ]);
    }

    #[Test]
    public function un_invitado_puede_pedir_aviso_de_stock_con_whatsapp(): void
    {
        $product = $this->makeProduct();

        $this->post(route('stock-alerts.store'), [
            'product_id' => $product->id,
            'size' => '40',
            'whatsapp' => '59170000000',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $product->id,
            'size' => '40',
            'whatsapp' => '59170000000',
            'status' => StockAlert::STATUS_PENDIENTE,
            'user_id' => null,
        ]);
    }

    #[Test]
    public function un_cliente_logueado_usa_su_whatsapp_registrado(): void
    {
        $product = $this->makeProduct();
        $user = User::factory()->create(['phone' => '59110000000']);

        $this->actingAs($user)->post(route('stock-alerts.store'), [
            'product_id' => $product->id,
            'size' => '40',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $product->id,
            'size' => '40',
            'whatsapp' => '59110000000',
            'user_id' => $user->id,
        ]);
    }

    #[Test]
    public function el_admin_puede_marcar_un_aviso_como_notificado(): void
    {
        $alert = StockAlert::create([
            'product_id' => $this->makeProduct()->id,
            'size' => '40',
            'whatsapp' => '59170000000',
            'status' => StockAlert::STATUS_PENDIENTE,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->patch(route('admin.stock-alerts.notify', $alert->id))
            ->assertRedirect();

        $this->assertSame(StockAlert::STATUS_NOTIFICADO, $alert->fresh()->status);
    }
}
