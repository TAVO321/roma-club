<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    private const WITH_BRAND_CATEGORY = ['brandRel', 'categoryRel'];

    private const FILTERS_CACHE_KEY = 'catalog.filters.v3';

    private const HOME_CACHE_KEY = 'catalog.home.v2';

    private const HOME_CACHE_TTL = 600;

    /** Rango estándar de tallas europeas: niños (18–35) y adultos (36–47). */
    private const EU_SIZES_START = 18;

    private const EU_SIZES_END = 47;

    private function catalogFilters(): array
    {
        return Cache::remember(self::FILTERS_CACHE_KEY, 3600, function () {
            $sizes = Product::available()->pluck('sizes')
                ->filter()
                ->flatMap(fn (array $list) => collect($list)->filter(fn ($qty) => $qty > 0)->keys())
                ->unique();

            $sizes = collect(range(self::EU_SIZES_START, self::EU_SIZES_END))
                ->merge($sizes)
                ->unique()
                ->sortBy(fn ($size) => (float) $size)
                ->values()
                ->map(fn ($size) => (string) $size)
                ->all();

            return [
                'genders' => Product::available()->whereNotNull('gender')->where('gender', '!=', '')
                    ->distinct()->orderBy('gender')->pluck('gender')->all(),
                'colors' => Product::available()->whereNotNull('color')->where('color', '!=', '')
                    ->distinct()->orderBy('color')->pluck('color')->all(),
                'sizes' => $sizes,
                'brands' => Brand::orderBy('name')->pluck('name')->all(),
                'categories' => Category::orderBy('name')->pluck('name')->all(),
            ];
        });
    }

    public function home(Request $request): Response
    {
        $recent = [];

        if ($request->filled('recent')) {
            $ids = array_filter(array_map('intval', explode(',', (string) $request->input('recent'))));

            $ordered = Product::available()->with(self::WITH_BRAND_CATEGORY)->whereIn('id', $ids)->get()->keyBy('id');
            $recent = collect($ids)
                ->map(fn ($id) => $ordered->get($id))
                ->filter()
                ->take(8)
                ->values()
                ->all();
        }

        ['featured' => $featured, 'latest' => $latest, 'stats' => $stats] = Cache::remember(
            self::HOME_CACHE_KEY,
            self::HOME_CACHE_TTL,
            function (): array {
                return [
                    'featured' => Product::available()->with(self::WITH_BRAND_CATEGORY)->where('featured', true)
                        ->orderBy('id')->take(8)->get()->toArray(),
                    'latest' => Product::available()->with(self::WITH_BRAND_CATEGORY)->latest()->take(8)->get()->toArray(),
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
            'recent' => $recent,
            'stats' => $stats,
        ]);
    }

    public function index(Request $request): Response
    {
        $query = Product::available()->with(self::WITH_BRAND_CATEGORY);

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
            $query->where('color', $color);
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

        $products = $query->paginate(12)->withQueryString();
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

    public function show(Product $product): Response
    {
        abort_unless($product->active && $product->totalStock() > 0, 404);

        $product->load([...self::WITH_BRAND_CATEGORY, 'images']);

        $product->images->each(function ($image) {
            $original = (string) $image->url;
            $image->url = ImageOptimizer::variantUrl($original, 1200);
            $image->thumb_url = ImageOptimizer::variantUrl($original, 480);
        });

        $reviews = Review::with('user:id,name')
            ->where('product_id', $product->id)
            ->when(auth()->check(), fn ($q) => $q->where(fn ($inner) => $inner
                ->where('approved', true)
                ->orWhere('user_id', auth()->id())))
            ->when(! auth()->check(), fn ($q) => $q->where('approved', true))
            ->orderByDesc('created_at')
            ->get();

        $approved = $reviews->where('approved', true)->values();

        return Inertia::render('Catalog/Show', [
            'product' => $product,
            'reviews' => $approved,
            'reviewStats' => [
                'avg' => $approved->count() ? round($approved->avg('rating'), 1) : 0,
                'count' => $approved->count(),
            ],
            'myReview' => $reviews->first(fn (Review $r) => auth()->check() && $r->user_id === auth()->id()),
            'related' => Product::available()->with(self::WITH_BRAND_CATEGORY)
                ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
                ->where('id', '!=', $product->id)
                ->orderBy('id')
                ->take(4)
                ->get(),
        ]);
    }
}
