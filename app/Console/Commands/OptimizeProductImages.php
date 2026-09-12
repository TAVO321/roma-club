<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class OptimizeProductImages extends Command
{
    protected $signature = 'products:optimize-images';

    protected $description = 'Genera variantes WebP de todas las imágenes de productos (subidas y galería).';

    public function handle(): int
    {
        $products = Product::with('images')->get(['id', 'image']);
        $paths = [];

        foreach ($products as $product) {
            $urls = [
                $product->image,
            ];

            foreach ($product->gallery ?? [] as $galleryUrl) {
                $urls[] = is_string($galleryUrl) ? $galleryUrl : ($galleryUrl['url'] ?? null);
            }

            foreach ($product->images as $image) {
                $urls[] = $image->url;
            }

            foreach (array_filter($urls) as $url) {
                $path = ImageOptimizer::diskPathFromUrl((string) $url);

                if ($path !== null && str_starts_with($path, 'productos/')) {
                    $paths[$path] = true;
                }
            }
        }

        if ($paths === []) {
            $this->info('No hay imágenes de productos para optimizar.');

            return self::SUCCESS;
        }

        $this->info('Optimizando '.count($paths).' imágenes…');

        $bar = $this->output->createProgressBar(count($paths));
        $bar->start();

        foreach (array_keys($paths) as $path) {
            ImageOptimizer::optimize($path);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Listo. Guardando: '.trim(Storage::disk('public')->url(''), '/'));

        Cache::forget('catalog.home.v2');
        Cache::forget('catalog.filters.v2');

        return self::SUCCESS;
    }
}
