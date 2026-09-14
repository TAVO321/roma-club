<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class OptimizeImages extends Command
{
    protected $signature = 'images:optimize {--force : Regenerar variantes aunque existan}';

    protected $description = 'Genera las variantes WebP (480/1200) de las imágenes de todos los productos';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $offset = 0;
        $batch = 50;
        $done = 0;

        while (true) {
            $products = Product::with('images')->orderBy('id')->skip($offset)->take($batch)->get();

            if ($products->isEmpty()) {
                break;
            }

            foreach ($products as $product) {
                $paths = collect();

                foreach ([$product->image, ...$product->images->pluck('url')] as $url) {
                    if (! $url) {
                        continue;
                    }
                    $path = ImageOptimizer::diskPathFromUrl($url);
                    if ($path && str_starts_with($path, 'productos/')) {
                        $paths->push($path);
                    }
                }

                foreach ($paths->unique() as $path) {
                    $force = $this->option('force');
                    $missing = collect(ImageOptimizer::WIDTHS)->contains(
                        fn ($width) => ! $disk->exists(ImageOptimizer::variantPath($path, $width)),
                    );

                    if ($force || $missing) {
                        ImageOptimizer::optimize($path);
                        $done++;
                        $this->info("{$product->name}: {$path}");
                    }
                }
            }

            $offset += $batch;
        }

        $this->info("Optimizadas {$done} imágenes.");

        return self::SUCCESS;
    }
}
