<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\ImageOptimizer;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Storage;

class ImageOptimizerTest extends TestCase
{
    public function test_variant_url_devuelve_el_original_cuando_no_hay_variante(): void
    {
        Storage::fake('public');

        $url = rtrim((string) Storage::disk('public')->url(''), '/').'/productos/producto-a.jpg';
        Storage::disk('public')->put('productos/producto-a.jpg', 'contenido');

        $this->assertSame($url, ImageOptimizer::variantUrl($url, 480));
        $this->assertSame($url, ImageOptimizer::variantUrl($url, 1200));
    }

    public function test_no_optimiza_urls_externas(): void
    {
        $url = 'https://picsum.photos/640';

        $this->assertNull(ImageOptimizer::diskPathFromUrl($url));
        $this->assertSame($url, ImageOptimizer::variantUrl($url, 480));
    }

    public function test_optimize_genera_variantes_webp(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible en este entorno.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $disk->put('productos/producto-x.jpg', base64_decode(
            '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AKp//2Q=='
        ));

        ImageOptimizer::optimize('productos/producto-x.jpg');

        $this->assertTrue($disk->exists('productos/producto-x-480w.webp'));
        $this->assertTrue($disk->exists('productos/producto-x-1200w.webp'));

        $url = rtrim((string) $disk->url(''), '/').'/productos/producto-x.jpg';

        $this->assertStringEndsWith('-480w.webp', ImageOptimizer::variantUrl($url, 480));
        $this->assertStringEndsWith('-1200w.webp', ImageOptimizer::variantUrl($url, 1200));
    }

    public function test_los_accesores_de_producto_resuelven_la_variante_o_el_original(): void
    {
        Storage::fake('public');

        $base = rtrim((string) Storage::disk('public')->url(''), '/');
        $url = $base.'/productos/producto-y.jpg';

        $product = new Product(['image' => $url, 'name' => 'Campera prueba']);

        $this->assertSame($url, $product->image_webp);
        $this->assertSame($url, $product->image_large);
    }

    private function magickAvailable(): bool
    {
        exec('command -v magick 2>/dev/null', $output, $exit);

        return $exit === 0;
    }
}
