<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OptimizeImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_webp_variants_for_products_without_them(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $disk->put('productos/galaxy-s24.jpg', file_get_contents(dirname(__DIR__).'/fixtures/wide.jpg'));

        $base = rtrim((string) $disk->url(''), '/');

        $product = Product::create([
            'name' => 'Galaxy S24',
            'slug' => 'galaxy-s24',
            'image' => "{$base}/productos/galaxy-s24.jpg",
            'price' => 100,
            'active' => true,
            'gender' => 'Hombre',
        ]);

        $exit = Artisan::call('images:optimize');

        $this->assertSame(0, $exit);
        $this->assertTrue($disk->exists('productos/galaxy-s24-480w.webp'));
        $this->assertTrue($disk->exists('productos/galaxy-s24-1200w.webp'));
    }

    public function test_command_generates_gallery_variants(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $disk->put('productos/jordan-1.jpg', file_get_contents(dirname(__DIR__).'/fixtures/wide.jpg'));

        $base = rtrim((string) $disk->url(''), '/');

        $product = Product::create([
            'name' => 'Jordan 1',
            'slug' => 'jordan-1',
            'image' => "{$base}/productos/jordan-1.jpg",
            'price' => 150,
            'active' => true,
            'gender' => 'Unisex',
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'url' => "{$base}/productos/jordan-1.jpg",
            'position' => 0,
        ]);

        Artisan::call('images:optimize');

        $this->assertTrue($disk->exists('productos/jordan-1-480w.webp'));
        $this->assertTrue($disk->exists('productos/jordan-1-1200w.webp'));
    }

    public function test_command_skips_images_with_existing_variants(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $disk->put('productos/airmax.jpg', file_get_contents(dirname(__DIR__).'/fixtures/wide.jpg'));

        $base = rtrim((string) $disk->url(''), '/');

        Product::create([
            'name' => 'AirMax',
            'slug' => 'airmax',
            'image' => "{$base}/productos/airmax.jpg",
            'price' => 200,
            'active' => true,
            'gender' => 'Unisex',
        ]);

        // First run: generates variants
        Artisan::call('images:optimize');

        // Second run: 0 optimized (nothing to do)
        $output = Artisan::call('images:optimize');
        $this->assertSame(0, $output);
    }

    public function test_command_regenerates_variants_with_force_flag(): void
    {
        if (! $this->magickAvailable()) {
            $this->markTestSkipped('ImageMagick no está disponible.');
        }

        Storage::fake('public');
        $disk = Storage::disk('public');

        $disk->put('productos/puma-rs.jpg', file_get_contents(dirname(__DIR__).'/fixtures/wide.jpg'));

        $base = rtrim((string) $disk->url(''), '/');

        Product::create([
            'name' => 'Puma RS',
            'slug' => 'puma-rs',
            'image' => "{$base}/productos/puma-rs.jpg",
            'price' => 90,
            'active' => true,
            'gender' => 'Unisex',
        ]);

        Artisan::call('images:optimize');
        $this->assertTrue($disk->exists('productos/puma-rs-480w.webp'));

        Artisan::call('images:optimize', ['--force' => true]);
        $this->assertTrue($disk->exists('productos/puma-rs-480w.webp'));
    }

    private function magickAvailable(): bool
    {
        exec('command -v magick 2>/dev/null', $output, $exit);

        return $exit === 0;
    }
}
