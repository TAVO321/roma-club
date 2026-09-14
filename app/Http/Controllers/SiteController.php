<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Product;
use App\Services\ImageOptimizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        return response()->json(['favorited' => $favorited]);
    }

    /**
     * Devuelve productos por IDs para la página de favoritos (frontend localStorage).
     */
    public function favoritesData(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(50)
            ->values();

        $products = Product::available()
            ->with('brandRel', 'categoryRel')
            ->whereIn('id', $ids)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map($this->cardShape(...));

        return response()->json(['products' => $products]);
    }

    /**
     * Devuelve productos por IDs preservando el orden, para "recientemente vistos"
     * (frontend localStorage). Equal al mapeo de ProductCard.
     */
    public function recentData(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(8)
            ->values();

        $byId = Product::available()
            ->with('brandRel', 'categoryRel')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $products = collect($ids)
            ->map(fn ($id) => $byId->get($id))
            ->filter()
            ->values()
            ->map($this->cardShape(...));

        return response()->json(['products' => $products]);
    }

    private function cardShape(Product $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'brand' => $p->brand,
            'price' => (float) $p->price,
            'compare_at_price' => $p->compare_at_price !== null ? (float) $p->compare_at_price : null,
            'image' => $p->image,
            'image_webp' => $p->image ? ImageOptimizer::variantUrl($p->image, 480) : null,
            'slug' => $p->slug,
            'stock_total' => $p->totalStock(),
            'gender' => $p->gender,
            'color' => $p->color,
        ];
    }
}
