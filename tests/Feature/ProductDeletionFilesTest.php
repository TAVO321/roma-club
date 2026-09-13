<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductDeletionFilesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function eliminar_un_producto_borra_original_y_variantes_webp_del_storage(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('productos/cover.jpg', 'original');
        $disk->put('productos/cover-480w.webp', 'webp480');
        $disk->put('productos/cover-1200w.webp', 'webp1200');
        $disk->put('productos/galeria.jpg', 'galeria');

        $product = Product::create([
            'name' => 'Para borrar',
            'slug' => 'borrar-'.uniqid(),
            'price' => 10,
            'sizes' => ['40' => 5],
            'image' => $disk->url('productos/cover.jpg'),
            'active' => true,
        ]);
        $product->images()->create(['url' => $disk->url('productos/cover.jpg'), 'position' => 0]);
        $product->images()->create(['url' => $disk->url('productos/galeria.jpg'), 'position' => 1]);
        $product->images()->create(['url' => 'https://picsum.photos/seed/x/600/400', 'position' => 2]);

        $product->delete();

        $disk->assertMissing('productos/cover.jpg');
        $disk->assertMissing('productos/cover-480w.webp');
        $disk->assertMissing('productos/cover-1200w.webp');
        $disk->assertMissing('productos/galeria.jpg');
        $this->assertDatabaseCount('product_images', 0);
    }

    #[Test]
    public function eliminar_un_producto_con_urls_externas_no_toca_el_storage(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('productos/otra.jpg', 'intacto');

        $product = Product::create([
            'name' => 'Externo',
            'slug' => 'externo-'.uniqid(),
            'price' => 10,
            'sizes' => ['40' => 5],
            'image' => 'https://picsum.photos/seed/y/600/400',
            'active' => true,
        ]);

        $product->delete();

        $disk->assertExists('productos/otra.jpg');
    }

    #[Test]
    public function borrar_desde_el_panel_de_admin_limpia_los_archivos_del_producto(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('productos/panel.jpg', 'foto');

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@roma.club',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $product = Product::create([
            'name' => 'Desde panel',
            'slug' => 'panel-'.uniqid(),
            'price' => 15,
            'sizes' => ['40' => 5],
            'image' => $disk->url('productos/panel.jpg'),
            'active' => true,
        ]);
        $product->images()->create(['url' => $disk->url('productos/panel.jpg'), 'position' => 0]);

        $this->actingAs($admin);

        $this->delete(route('admin.products.destroy', $product))->assertRedirect();

        $disk->assertMissing('productos/panel.jpg');
        $this->assertDatabaseCount('products', 0);
    }
}
