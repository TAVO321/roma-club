<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StorefrontImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible en este entorno.');
        }
    }

    #[Test]
    public function la_galeria_usa_1200w_y_los_thumbs_480w_con_variantes_reales(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $base = rtrim((string) $disk->url(''), '/');

        $disk->put('productos/gal-1.jpg', file_get_contents(dirname(__DIR__).'/fixtures/wide.jpg'));
        $medium = tempnam(sys_get_temp_dir(), 'romamid').'.jpg';
        exec('magick '.escapeshellarg(dirname(__DIR__).'/fixtures/wide.jpg').' -resize 800x '.escapeshellarg($medium).' 2>/dev/null');
        $disk->put('productos/gal-2.jpg', file_get_contents($medium));
        @unlink($medium);

        ImageOptimizer::optimize('productos/gal-1.jpg');
        ImageOptimizer::optimize('productos/gal-2.jpg');

        $product = Product::create([
            'name' => 'Zapatilla Foto',
            'slug' => 'zapatilla-foto-'.uniqid(),
            'price' => 100,
            'image' => $base.'/productos/gal-1.jpg',
            'sizes' => ['40' => 1],
            'active' => true,
        ]);
        $product->images()->create(['url' => $base.'/productos/gal-1.jpg', 'position' => 0]);
        $product->images()->create(['url' => $base.'/productos/gal-2.jpg', 'position' => 1]);

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page->component('Catalog/Show')
                ->where('product.images.0.url', $base.'/productos/gal-1.jpg')
                ->where('product.images.0.url_large', $base.'/productos/gal-1-1200w.webp')
                ->where('product.images.0.url_webp', $base.'/productos/gal-1-480w.webp')
                ->where('product.images.1.url', $base.'/productos/gal-2.jpg')
                ->where('product.images.1.url_large', $base.'/productos/gal-2.jpg')
                ->where('product.images.1.url_webp', $base.'/productos/gal-2-480w.webp'));
    }

    private function magickAvailable(): bool
    {
        exec('command -v magick 2>/dev/null', $output, $exit);

        return $exit === 0;
    }
}
