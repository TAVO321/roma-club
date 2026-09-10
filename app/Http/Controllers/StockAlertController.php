<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockAlertController extends Controller
{
    /**
     * El cliente pide aviso de stock para un producto y talla.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'size' => ['nullable', 'string', 'max:8'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
        ]);

        $product = Product::findOrFail($data['product_id']);

        $existing = StockAlert::where('product_id', $product->id)
            ->where('size', $data['size'] ?? null)
            ->where('user_id', $request->user()?->id)
            ->where('status', StockAlert::STATUS_PENDIENTE)
            ->exists();

        if ($request->user() && $existing) {
            return redirect()->route('products.show', $product)
                ->with('error', 'Ya estás en la lista de aviso para esa talla.');
        }

        $whatsapp = preg_replace('/[^0-9+]/', '', $data['whatsapp'] ?? '');
        if (! $whatsapp && $request->user()?->phone) {
            $whatsapp = $request->user()->phone;
        }

        StockAlert::create([
            'product_id' => $product->id,
            'size' => $data['size'] ?? null,
            'user_id' => $request->user()?->id,
            'whatsapp' => $whatsapp ?: null,
        ]);

        return redirect()->route('products.show', $product)
            ->with('success', 'Te avisamos cuando repongamos stock.');
    }
}
