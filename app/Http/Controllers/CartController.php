<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index(): Response
    {
        $items = $this->cart->items()
            ->map(fn (CartItem $item) => [
                'id' => $item->id,
                'qty' => $item->qty,
                'size' => $item->size,
                'slug' => $item->product->slug,
                'name' => $item->product->name,
                'brand' => $item->product->brand,
                'image' => $item->product->image_webp ?? $item->product->image,
                'price' => (float) $item->product->price,
                'stock' => $item->size ? $item->product->stockFor($item->size) : $item->product->totalStock(),
                'line_total' => round($item->qty * (float) $item->product->price, 2),
            ])
            ->values();

        $coupon = $this->cart->coupon();

        return Inertia::render('Cart/Index', [
            'items' => $items,
            'subtotal' => round($this->cart->subtotal(), 2),
            'discount' => $this->cart->discount(),
            'total' => round($this->cart->total(), 2),
            'coupon' => $coupon ? [
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => (float) $coupon->value,
            ] : null,
        ]);
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $code = $request->validate([
            'code' => ['required', 'string', 'max:40'],
        ], [
            'code.required' => 'El código del cupón es obligatorio.',
        ])['code'];
        [$ok, $message] = $this->cart->applyCoupon($code);

        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->removeCoupon();

        return back()->with('success', 'Cupón removido.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'size' => ['nullable', 'string', 'max:60'],
            'qty' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'product_id.required' => 'El producto es obligatorio.',
            'qty.required' => 'La cantidad es obligatoria.',
            'qty.min' => 'La cantidad debe ser al menos 1.',
            'qty.max' => 'La cantidad no puede ser mayor a 99.',
        ]);

        $product = Product::available()->findOrFail($data['product_id']);

        $stock = ! empty($data['size']) ? $product->stockFor($data['size']) : $product->totalStock();

        if ($stock < 1) {
            return back()->with('error', 'Esa medida no tiene stock disponible.');
        }

        if ($data['qty'] > $stock) {
            return back()->with('error', "Solo hay {$stock} unidades de «{$product->name}» en stock.");
        }

        $this->cart->add($product, $data['size'] ?? null, $data['qty']);

        return redirect()->back()->with('success', 'Agregado al carrito.');
    }

    public function update(CartItem $cartItem, Request $request): RedirectResponse
    {
        $qty = (int) $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'qty.required' => 'La cantidad es obligatoria.',
            'qty.min' => 'La cantidad debe ser al menos 1.',
            'qty.max' => 'La cantidad no puede ser mayor a 99.',
        ])['qty'];

        abort_unless($this->cart->owns($cartItem), 403);

        $this->cart->update($cartItem, $qty);

        return back();
    }

    public function destroy(CartItem $cartItem): RedirectResponse
    {
        abort_unless($this->cart->owns($cartItem), 403);

        $this->cart->remove($cartItem);

        return back();
    }
}
