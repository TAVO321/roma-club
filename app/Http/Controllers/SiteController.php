<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Product;
use App\Models\Setting;
use App\Services\ImageOptimizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class SiteController extends Controller
{
    public function talles(): Response
    {
        return Inertia::render('Static/Talles');
    }

    public function ayuda(): Response
    {
        return Inertia::render('Static/Ayuda');
    }

    public function favorites(): Response
    {
        return Inertia::render('Favoritos');
    }

    /**
     * Marca o desmarca un producto como favorito del usuario logueado.
     */
    public function toggleFavorite(Request $request, Product $product): JsonResponse
    {
        $favorite = Favorite::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($favorite) {
            $favorite->delete();
            $favorited = false;
        } else {
            Favorite::create([
                'user_id' => $request->user()->id,
                'product_id' => $product->id,
            ]);
            $favorited = true;
        }

        Cache::forget("user.{$request->user()->id}.favorites");

        return response()->json(['favorited' => $favorited]);
    }

    /**
     * Devuelve productos por IDs para favoritos (frontend localStorage).
     */
    public function favoritesData(Request $request): JsonResponse
    {
        return $this->productsByIds($request, Setting::int('store.favorites_api_max', 50), false);
    }

    /**
     * Devuelve productos por IDs preservando el orden, para "recientemente vistos".
     */
    public function recentData(Request $request): JsonResponse
    {
        return $this->productsByIds($request, Setting::int('store.recent_api_max', 8), true);
    }

    private function productsByIds(Request $request, int $limit, bool $preserveOrder): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take($limit)
            ->values()
            ->sort()
            ->values();

        $cacheKey = 'api.products_by_ids.'.md5($ids->implode(','));

        $products = Cache::remember($cacheKey, 60, function () use ($ids, $preserveOrder, $limit) {
            $byId = Product::available()
                ->with('brandRel:id,name', 'categoryRel:id,name', 'colorRel:id,name', 'colorsRel:id,name,hex', 'categories:id,name,icon')
                ->whereIn('id', $ids)
                ->get()
                ->keyBy('id');

            // Resolvemos las variantes de todas las imágenes en un solo pool: en
            // frío, un HEAD en serie por producto demoraba la lista varios segundos.
            ImageOptimizer::primeVariantsBatch($byId->pluck('image'), [ImageOptimizer::CARD_WIDTH]);

            return $preserveOrder
                ? collect($ids)->map(fn ($id) => $byId->get($id))->filter()->values()->map($this->cardShape(...))
                : $byId->sortKeysDesc()->take($limit)->values()->map($this->cardShape(...));
        });

        return response()->json(['products' => $products]);
    }

    private function cardShape(Product $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'brand' => $p->brand,
            'brand_logo' => $p->brand_logo,
            'price' => (float) $p->price,
            'compare_at_price' => $p->compare_at_price !== null ? (float) $p->compare_at_price : null,
            'image' => $p->image,
            'image_webp' => $p->image_webp,
            'slug' => $p->slug,
            'stock_total' => $p->totalStock(),
            'gender' => $p->gender,
            'color' => $p->color,
            'colors' => $p->colors,
            'color_swatches' => $p->color_swatches,
            'categories' => $p->categories,
        ];
    }
}
