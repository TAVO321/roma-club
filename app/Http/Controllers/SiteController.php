<?php

namespace App\Http\Controllers;

use App\Models\Product;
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
     * Devuelve productos por IDs para la página de favoritos (frontend localStorage).
     */
    public function favoritesData(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        $products = Product::available()
            ->with('brandRel', 'categoryRel')
            ->whereIn('id', $ids)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'brand' => $p->brand,
                'price' => (float) $p->price,
                'compare_at_price' => $p->compare_at_price !== null ? (float) $p->compare_at_price : null,
                'image' => $p->image,
                'slug' => $p->slug,
                'in_stock' => $p->totalStock() > 0,
                'stock_total' => $p->totalStock(),
            ]);

        return response()->json(['products' => $products]);
    }
}
