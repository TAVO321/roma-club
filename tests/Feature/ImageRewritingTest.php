<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Services\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use ReflectionProperty;
use Tests\TestCase;

class ImageRewritingTest extends TestCase
{
    use RefreshDatabase;

    private const LEGACY_BASE = 'https://fls-bucket.laravel.cloud';

    private const PUBLIC_BASE = 'https://cdn.romaclub.com';

    protected function tearDown(): void
    {
        $resolved = new ReflectionProperty(Setting::class, 'resolved');
        $resolved->setValue([]);
        Cache::flush();

        parent::tearDown();
    }

    public function test_variant_url_reescribe_la_legacy_a_la_base_publica_y_resuelve_la_variante(): void
    {
        Setting::set('images.public_url', self::PUBLIC_BASE);

        Http::fake([
            self::PUBLIC_BASE.'/*' => Http::response(''),
            self::LEGACY_BASE.'/*' => Http::response('', 404),
        ]);

        $url = self::LEGACY_BASE.'/productos/gal-1.jpg';

        $this->assertSame(
            self::PUBLIC_BASE.'/productos/gal-1-480w.webp',
            ImageOptimizer::variantUrl($url, 480),
        );

        Http::assertSent(fn ($request) => str_starts_with($request->url(), self::PUBLIC_BASE));
        Http::assertNotSent(fn ($request) => str_starts_with($request->url(), self::LEGACY_BASE));
    }

    public function test_variant_url_vuelve_a_la_legacy_si_la_variante_no_existe(): void
    {
        Setting::set('images.public_url', self::PUBLIC_BASE);

        Http::fake([
            self::PUBLIC_BASE.'/*' => Http::response('', 404),
        ]);

        $url = self::LEGACY_BASE.'/productos/gal-1.jpg';

        $this->assertSame($url, ImageOptimizer::variantUrl($url, 480));
    }

    public function test_disk_path_from_url_resuelve_tanto_la_legacy_como_la_base_publica(): void
    {
        Setting::set('images.public_url', self::PUBLIC_BASE);

        $this->assertSame('productos/gal-1.jpg', ImageOptimizer::diskPathFromUrl(self::LEGACY_BASE.'/productos/gal-1.jpg'));
        $this->assertSame('productos/gal-1.jpg', ImageOptimizer::diskPathFromUrl(self::PUBLIC_BASE.'/productos/gal-1.jpg'));
    }

    public function test_los_accesores_de_imagen_reescriben_urls_legacy_a_la_base_publica(): void
    {
        Setting::set('images.public_url', self::PUBLIC_BASE);

        Http::fake([
            self::PUBLIC_BASE.'/*' => Http::response('', 404),
        ]);

        $product = new Product(['image' => self::LEGACY_BASE.'/productos/gal-1.jpg', 'name' => 'Zapatilla roma']);
        $this->assertSame(self::PUBLIC_BASE.'/productos/gal-1.jpg', $product->image);
        $this->assertSame(self::PUBLIC_BASE.'/productos/gal-1.jpg', $product->image_webp);
        $this->assertSame(self::PUBLIC_BASE.'/productos/gal-1.jpg', $product->image_large);

        $image = new ProductImage(['url' => self::LEGACY_BASE.'/productos/gal-2.jpg']);
        $this->assertSame(self::PUBLIC_BASE.'/productos/gal-2.jpg', $image->url);

        $brand = new Brand(['logo' => self::LEGACY_BASE.'/logos/roma.jpg']);
        $this->assertSame(self::PUBLIC_BASE.'/logos/roma.jpg', $brand->logo);

        $category = new Category(['icon' => self::LEGACY_BASE.'/iconos/tenis.jpg']);
        $this->assertSame(self::PUBLIC_BASE.'/iconos/tenis.jpg', $category->icon);
    }

    public function test_prime_variants_batch_apunta_a_la_base_publica_y_no_consulta_la_legacy(): void
    {
        Setting::set('images.public_url', self::PUBLIC_BASE);

        Http::fake([
            self::PUBLIC_BASE.'/*' => Http::response(''),
            self::LEGACY_BASE.'/*' => Http::response(''),
        ]);

        ImageOptimizer::primeVariantsBatch([self::LEGACY_BASE.'/productos/a.jpg'], [480]);

        Http::assertSent(fn ($request) => str_starts_with($request->url(), self::PUBLIC_BASE));
        Http::assertNotSent(fn ($request) => str_starts_with($request->url(), self::LEGACY_BASE));
    }
}
