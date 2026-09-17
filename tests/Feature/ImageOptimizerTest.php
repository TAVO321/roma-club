<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\ImageOptimizer;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Http;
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

    public function test_resuelve_variante_remota_del_bucket_aunque_no_sea_la_base_local(): void
    {
        $path = 'productos/producto-remoto.jpg';
        $url = 'https://fls-bucket.laravel.cloud/'.$path;

        Http::fake([
            'fls-bucket.laravel.cloud/*' => Http::response(''), // 200 por default
        ]);

        $this->assertEquals(
            'https://fls-bucket.laravel.cloud/'.ImageOptimizer::variantPath($path, 480),
            ImageOptimizer::variantUrl($url, 480),
        );
    }

    public function test_no_usa_la_variante_remota_si_el_head_devuelve_404(): void
    {
        $path = 'productos/producto-ausente.jpg';
        $url = 'https://fls-bucket.laravel.cloud/'.$path;

        Http::fake([
            'fls-bucket.laravel.cloud/*' => Http::response('', 404),
        ]);

        $this->assertSame($url, ImageOptimizer::variantUrl($url, 480));
        $this->assertSame($url, ImageOptimizer::variantUrl($url, 1200));
    }

    public function test_optimize_genera_variantes_webp(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible en este entorno.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $disk->put('productos/producto-x.jpg', file_get_contents(dirname(__DIR__).'/fixtures/wide.jpg'));

        ImageOptimizer::optimize('productos/producto-x.jpg');

        $this->assertTrue($disk->exists('productos/producto-x-480w.webp'));
        $this->assertTrue($disk->exists('productos/producto-x-1200w.webp'));

        $url = rtrim((string) $disk->url(''), '/').'/productos/producto-x.jpg';

        $this->assertStringEndsWith('-480w.webp', ImageOptimizer::variantUrl($url, 480));
        $this->assertStringEndsWith('-1200w.webp', ImageOptimizer::variantUrl($url, 1200));
    }

    public function test_optimize_omite_variantes_mas_chicas_que_el_original(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible en este entorno.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $disk->put('productos/producto-small.jpg', base64_decode(
            '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AKp//2Q=='
        ));

        ImageOptimizer::optimize('productos/producto-small.jpg');

        $this->assertFalse($disk->exists('productos/producto-small-480w.webp'));
        $this->assertFalse($disk->exists('productos/producto-small-1200w.webp'));
    }

    public function test_imagen_intermedia_omite_la_1200_sin_romper_la_url_del_producto(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible en este entorno.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $source = tempnam(sys_get_temp_dir(), 'romamid').'.jpg';
        exec('magick '.escapeshellarg(dirname(__DIR__).'/fixtures/wide.jpg').' -resize 800x '.escapeshellarg($source).' 2>/dev/null');
        $disk->put('productos/producto-mid.jpg', file_get_contents($source));
        @unlink($source);

        ImageOptimizer::optimize('productos/producto-mid.jpg');

        $this->assertTrue($disk->exists('productos/producto-mid-480w.webp'));
        $this->assertFalse($disk->exists('productos/producto-mid-1200w.webp'));

        $url = rtrim((string) $disk->url(''), '/').'/productos/producto-mid.jpg';

        $this->assertStringEndsWith('-480w.webp', ImageOptimizer::variantUrl($url, 480));
        $this->assertSame($url, ImageOptimizer::variantUrl($url, 1200));
    }

    public function test_optimize_usa_el_origen_local_sin_re_descargar(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible en este entorno.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $source = tempnam(sys_get_temp_dir(), 'romatest').'.jpg';
        file_put_contents($source, file_get_contents(dirname(__DIR__).'/fixtures/wide.jpg'));

        $disk->put('productos/producto-z.jpg', 'no se lee desde el disco');

        // El disco no tiene la imagen real: solo puede funcionar leyendo $source.
        ImageOptimizer::optimize('productos/producto-z.jpg', $source);

        $this->assertTrue($disk->exists('productos/producto-z-480w.webp'));
        $this->assertTrue($disk->exists('productos/producto-z-1200w.webp'));

        @unlink($source);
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

    public function test_prime_variants_batch_resuelve_varias_imagenes_y_deja_la_cache_caliente(): void
    {
        $urls = [
            'https://fls-bucket.laravel.cloud/productos/a.jpg',
            'https://fls-bucket.laravel.cloud/productos/b.jpg',
        ];

        Http::fake([
            'fls-bucket.laravel.cloud/*' => Http::response(''),
        ]);

        ImageOptimizer::primeVariantsBatch($urls, [480]);

        Http::assertSentCount(2);

        // Con la caché ya caliente, resolver la URL no dispara otro HEAD.
        $this->assertStringEndsWith('-480w.webp', ImageOptimizer::variantUrl($urls[0], 480));
        $this->assertStringEndsWith('-480w.webp', ImageOptimizer::variantUrl($urls[1], 480));

        Http::assertSentCount(2);
    }

    public function test_prime_variants_batch_ignora_urls_locales_o_invalidas_sin_disparar_red(): void
    {
        Storage::fake('public');
        Http::fake();

        $local = rtrim((string) Storage::disk('public')->url(''), '/').'/productos/local.jpg';

        ImageOptimizer::primeVariantsBatch([$local, null, ''], [480]);

        Http::assertNothingSent();
    }

    private function magickAvailable(): bool
    {
        exec('command -v magick 2>/dev/null', $output, $exit);

        return $exit === 0;
    }
}
