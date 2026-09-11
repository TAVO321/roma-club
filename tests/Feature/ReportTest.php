<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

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
    public function el_reporte_mensual_responde(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.report'))->assertOk();
        $this->get(route('admin.report', ['month' => now()->format('Y-m')]))->assertOk();
    }

    #[Test]
    public function el_reporte_descarta_meses_invalidos(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.report', ['month' => 'bogus']))->assertOk();
    }

    #[Test]
    public function el_csv_incluye_las_ventas_del_mes(): void
    {
        $this->actingAs($this->admin());

        $product = Product::create([
            'name' => 'Caño de PVC 3/4',
            'slug' => 'canyo-pvc-'.uniqid(),
            'price' => 12.0,
            'compare_at_price' => 20.0,
            'sizes' => ['3 m' => 10],
            'active' => true,
        ]);

        $user = User::factory()->create();
        $order = Order::create([
            'code' => 'REP-'.uniqid(),
            'user_id' => $user->id,
            'status' => Order::STATUS_ENTREGADO,
            'total' => 24.0,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size' => '3 m',
            'qty' => 2,
            'price' => 12.0,
        ]);

        $month = now()->format('Y-m');
        $response = $this->get(route('admin.report.export', ['month' => $month]))
            ->assertOk()
            ->assertDownload('roma-club-reporte-'.$month.'.csv');

        $csv = $response->streamedContent();
        $this->assertTrue(str_starts_with($csv, "\xEF\xBB\xBF"), 'El CSV debe abrir bien en Excel (BOM UTF-8).');
        $this->assertStringContainsString($product->name, $csv);
        $this->assertStringContainsString('"Caño de PVC 3/4",2,24', $csv);
        $this->assertStringContainsString('12.00,20.00', $csv);
        $this->assertStringContainsString('Ventas por producto', $csv);
        $this->assertStringContainsString('Ventas por marca', $csv);
        $this->assertStringContainsString('Ventas por categoría', $csv);
        $this->assertStringContainsString('Pedidos del período', $csv);
        $this->assertStringContainsString('Cupones usados', $csv);
        $this->assertStringContainsString('REP-', $csv);
    }

    #[Test]
    public function el_export_acepta_un_rango_de_fechas(): void
    {
        $this->actingAs($this->admin());

        $from = now()->startOfMonth()->format('Y-m-d');
        $to = now()->format('Y-m-d');

        $response = $this->get(route('admin.report.export', ['from' => $from, 'to' => $to]))
            ->assertOk()
            ->assertDownload('roma-club-reporte-'.$from.'_'.$to.'.csv');

        $this->assertTrue(str_starts_with($response->streamedContent(), "\xEF\xBB\xBF"));
    }
}
