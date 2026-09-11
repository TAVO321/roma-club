<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->active, 404);

        $purchased = $request->user()->orders()
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->whereIn('status', [
                Order::STATUS_APARTADO,
                Order::STATUS_CONFIRMADO,
                Order::STATUS_ENVIADO,
                Order::STATUS_ENTREGADO,
            ])
            ->exists();

        abort_unless($purchased, 403, 'Necesitás tener este artículo en un apartado o compra para reseñarlo.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $existing = Review::where('product_id', $product->id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if ($existing) {
            return redirect()->route('products.show', $product)
                ->with('error', 'Ya reseñaste este artículo.');
        }

        Review::create([
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return redirect()->route('products.show', $product)
            ->with('success', 'Gracias por tu reseña. Se publicará apenas la revisemos.');
    }
}
