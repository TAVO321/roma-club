<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\Setting;
use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    private const WITH_BRAND_CATEGORY = ['brandRel', 'categoryRel', 'colorRel:id,name', 'colorsRel:id,name,hex', 'categories:id,name,icon'];

    public const FILTERS_CACHE_KEY = 'catalog.filters.v6';

    public const HOME_CACHE_KEY = 'catalog.home.v8';

    private const HOME_CACHE_TTL = 600;

    private const RELATED_CACHE_KEY = 'catalog.related.v5';

    private const RELATED_CACHE_TTL = 600;

    /** Anchos (px) de las variantes WebP: tarjeta galería y foto principal. */
    public const IMG_WEBP = 480;

    public const IMG_LARGE = 1200;

    private function homeCacheTtl(): int
    {
        return Setting::int('cache.catalog_home_ttl', self::HOME_CACHE_TTL);
    }

    private function relatedCacheTtl(): int
    {
        return Setting::int('cache.catalog_related_ttl', self::RELATED_CACHE_TTL);
    }

    private function euSizes(): array
    {
        $start = Setting::int('catalog.eu_sizes_start', self::EU_SIZES_START);
        $end = Setting::int('catalog.eu_sizes_end', self::EU_SIZES_END);

        return $end >= $start ? range($start, $end) : [];
    }

    private function pageSize(): int
    {
        return Setting::int('catalog.page_size', 12);
    }

    private function homeCount(string $key): int
    {
        return Setting::int($key, 4);
    }

    /** Rango estándar de tallas europeas: niños (18–35) y adultos (36–47). */
    private const EU_SIZES_START = 18;

    private const EU_SIZES_END = 47;

    private function catalogFilters(): array
    {
        return Cache::remember(self::FILTERS_CACHE_KEY, Setting::int('cache.catalog_filters_ttl', 3600), function () {
            $sizes = Product::active()->pluck('sizes')
                ->filter()
                ->flatMap(fn (array $list) => collect($list)->filter(fn ($qty) => $qty > 0)->keys())
                ->unique();

            $sizes = collect($this->euSizes())
                ->merge($sizes)
                ->unique()
                ->sortBy(fn ($size) => (float) $size)
                ->values()
                ->map(fn ($size) => (string) $size)
                ->all();

            return [
                'genders' => Product::active()->whereNotNull('gender')->where('gender', '!=', '')
                    ->distinct()->orderBy('gender')->pluck('gender')->all(),
                'colors' => Color::whereHas('productColors', fn ($q) => $q->active())->orderBy('name')->pluck('name')->all(),
                'sizes' => $sizes,
                'brands' => Brand::orderBy('name')->pluck('name')->all(),
                'categories' => Category::orderBy('name')->get(['id', 'name', 'icon'])->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name, 'icon' => $c->icon])->all(),
            ];
        });
    }

    public function home(): Response
    {
        ['featured' => $featured, 'latest' => $latest, 'soldOut' => $soldOut, 'offers' => $offers, 'stats' => $stats] = Cache::remember(
            self::HOME_CACHE_KEY,
            $this->homeCacheTtl(),
            function (): array {
                $featured = Product::available()->with(self::WITH_BRAND_CATEGORY)->where('featured', true)
                    ->orderBy('id')->take($this->homeCount('home.featured_count'))->get();

                $latest = Product::available()->with(self::WITH_BRAND_CATEGORY)->latest()->take($this->homeCount('home.latest_count'))->get();

                ImageOptimizer::primeVariantsBatch($featured->pluck('image')->merge($latest->pluck('image')), [self::IMG_WEBP]);

                $soldOut = Product::unavailable()->with(self::WITH_BRAND_CATEGORY)
                    ->whereDoesntHave('orderItems.order', fn ($query) => $query->where('status', Order::STATUS_APARTADO))
                    ->latest()
                    ->take($this->homeCount('home.unavailable_count'))
                    ->get();

                ImageOptimizer::primeVariantsBatch($soldOut->pluck('image'), [self::IMG_WEBP]);

                $offers = Product::onSale()->with(self::WITH_BRAND_CATEGORY)
                    ->latest()
                    ->take($this->homeCount('home.latest_count'))
                    ->get();

                ImageOptimizer::primeVariantsBatch($offers->pluck('image'), [self::IMG_WEBP]);

                return [
                    'featured' => $featured->toArray(),
                    'latest' => $latest->toArray(),
                    'soldOut' => $soldOut->map(function (Product $product): array {
                        $data = $product->toArray();
                        $data['state'] = 'soldout';

                        return $data;
                    })->all(),
                    'offers' => $offers->map(function (Product $product): array {
                        $data = $product->toArray();
                        $data['state'] = 'available';

                        return $data;
                    })->all(),
                    'stats' => [
                        'products' => Product::available()->count(),
                        'brands' => Product::available()->distinct('brand_id')->count('brand_id'),
                    ],
                ];
            },
        );

        return Inertia::render('Home', [
            'featured' => $featured,
            'latest' => $latest,
            'soldOut' => $soldOut,
            'offers' => $offers,
            'stats' => $stats,
        ]);
    }

    public function index(Request $request): Response
    {
        $query = Product::active()
            ->with(self::WITH_BRAND_CATEGORY)
            ->withCount(['orderItems as active_apartados_count' => fn ($query) => $query->whereHas('order', fn ($order) => $order->where('status', Order::STATUS_APARTADO))])
            ->where(function ($q) {
                $q->where('stock_total', '>', 0)
                    ->orWhereHas('orderItems.order', fn ($query) => $query->where('status', Order::STATUS_APARTADO));
            });

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('brandRel', fn ($brand) => $brand->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('categoryRel', fn ($category) => $category->where('name', 'like', "%{$search}%"));
            });
        }

        if ($brand = $request->input('brand')) {
            $query->whereHas('brandRel', fn ($q) => $q->where('name', $brand));
        }

        if ($category = $request->input('category')) {
            $query->whereHas('categories', fn ($q) => $q->where('name', $category));
        }

        if ($gender = $request->input('gender')) {
            $query->where('gender', $gender);
        }

        if ($color = $request->input('color')) {
            $query->whereHas('colorsRel', fn ($q) => $q->where('name', $color));
        }

        if ($size = $request->input('size')) {
            $query->where('sizes->'.$size, '>', 0);
        }

        $sort = $request->input('sort', 'latest');
        $dir = $request->input('dir', 'desc');
        $query->orderBy(match ($sort) {
            'price' => 'price',
            'name' => 'name',
            default => 'created_at',
        }, in_array($dir, ['asc', 'desc']) ? $dir : 'desc');

        $products = $query->paginate($this->pageSize())->withQueryString();

        ImageOptimizer::primeVariantsBatch($products->pluck('image'), [self::IMG_WEBP]);

        $products->getCollection()->transform(function (Product $product): Product {
            if ($product->stock_total <= 0) {
                $product->state = $product->active_apartados_count > 0 ? 'reserved' : 'soldout';
            } else {
                $product->state = 'available';
            }
            unset($product->active_apartados_count);

            return $product;
        });

        $catalogFilters = $this->catalogFilters();

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'filters' => $request->only(['search', 'brand', 'category', 'gender', 'color', 'size', 'sort', 'dir']),
            'brands' => $catalogFilters['brands'],
            'categories' => $catalogFilters['categories'],
            'genders' => $catalogFilters['genders'],
            'colors' => $catalogFilters['colors'],
            'sizes' => $catalogFilters['sizes'],
        ]);
    }

    public function soldOut(): Response
    {
        $products = Product::unavailable()
            ->with(self::WITH_BRAND_CATEGORY)
            ->whereDoesntHave('orderItems.order', fn ($query) => $query->where('status', Order::STATUS_APARTADO))
            ->latest()
            ->paginate($this->pageSize())
            ->withQueryString();

        ImageOptimizer::primeVariantsBatch($products->pluck('image'), [self::IMG_WEBP]);

        $products->getCollection()->transform(function (Product $product): Product {
            $product->state = 'soldout';

            return $product;
        });

        return Inertia::render('Catalog/SoldOut', [
            'products' => $products,
        ]);
    }

    public function offers(): Response
    {
        $products = Product::onSale()
            ->with(self::WITH_BRAND_CATEGORY)
            ->latest()
            ->paginate($this->pageSize())
            ->withQueryString();

        ImageOptimizer::primeVariantsBatch($products->pluck('image'), [self::IMG_WEBP]);

        $products->getCollection()->transform(function (Product $product): Product {
            $product->state = 'available';

            return $product;
        });

        return Inertia::render('Catalog/Offers', [
            'products' => $products,
        ]);
    }

    public function show(Product $product): Response
    {
        abort_unless($product->active, 404);

        $product->setAppends(['brand', 'category', 'category_icon', 'color', 'colors'])
            ->load([...self::WITH_BRAND_CATEGORY, 'images']);

        ImageOptimizer::primeVariants($product->image, [self::IMG_WEBP, self::IMG_LARGE]);

        if ($product->images->isNotEmpty()) {
            $product->images->each->setAppends(['url_webp', 'url_large'])->each(function (ProductImage $image) {
                ImageOptimizer::primeVariants($image->url, [self::IMG_WEBP, self::IMG_LARGE]);
            });
        }

        $reviews = Review::with('user:id,name')
            ->where('product_id', $product->id)
            ->when(auth()->check(), fn ($q) => $q->where(fn ($inner) => $inner
                ->where('approved', true)
                ->orWhere('user_id', auth()->id())))
            ->when(! auth()->check(), fn ($q) => $q->where('approved', true))
            ->orderByDesc('created_at')
            ->get();

        $approved = $reviews->where('approved', true)->values();

        $state = 'available';
        if ($product->totalStock() <= 0) {
            $state = $product->orderItems()
                ->whereHas('order', fn ($query) => $query->where('status', Order::STATUS_APARTADO))
                ->exists() ? 'reserved' : 'soldout';
        }

        return Inertia::render('Catalog/Show', [
            'product' => $product,
            'state' => $state,
            'reviews' => $approved,
            'reviewStats' => [
                'avg' => $approved->count() ? round($approved->avg('rating'), 1) : 0,
                'count' => $approved->count(),
            ],
            'myReview' => $reviews->first(fn (Review $r) => auth()->check() && $r->user_id === auth()->id()),
            'related' => Cache::remember(self::RELATED_CACHE_KEY.'.'.$product->id, $this->relatedCacheTtl(), function () use ($product) {
                $related = Product::available()->with(self::WITH_BRAND_CATEGORY)
                    ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
                    ->where('id', '!=', $product->id)
                    ->orderBy('id')
                    ->take($this->homeCount('home.latest_count'))
                    ->get();

                ImageOptimizer::primeVariantsBatch($related->pluck('image'), [self::IMG_WEBP]);

                return $related->each->setAppends(['brand', 'category', 'color', 'colors', 'image_webp']);
            }),
        ]);
    }
}
