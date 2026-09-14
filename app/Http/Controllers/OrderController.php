<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private CartService $cart) {}

    /**
     * Apartar (reservar) los artículos del carrito. Sin pago: retiene stock.
     */
    public function createApartado(Request $request): RedirectResponse
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Tu carrito está vacío.');
        }

        $apartadosActivos = Order::where('user_id', $request->user()->id)
            ->where('status', Order::STATUS_APARTADO)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();

        if ($apartadosActivos >= 3) {
            return back()->with('error', 'Ya tenés 3 apartados activos. Finalizá o dejá vencer uno antes.');
        }

        $coupon = $this->cart->coupon();
        $discount = $this->cart->discount();

        if ($coupon && ! $coupon->isValid()) {
            $this->cart->removeCoupon();

            return redirect()->route('cart.index')->with('error', 'El cupón dejó de estar vigente. Volvé a revisar tu carrito.');
        }

        $notes = trim((string) $request->input('notes', ''));

        try {
            $order = DB::transaction(function () use ($items, $request, $coupon, $discount, $notes): Order {
                $productIds = $items->map(fn (CartItem $item) => $item->product_id)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                // Bloqueamos los productos recién leídos: el descuento de stock
                // debe basarse en los tamaños actuales, sin sobrevender en requests
                // simultáneos.
                $fresh = Product::with('brandRel')->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

                $total = 0;
                foreach ($items as $item) {
                    $product = $fresh->get($item->product_id);
                    if (! $product) {
                        continue;
                    }

                    $sizeKey = $item->size ?? '';
                    $stock = $item->size ? $product->stockFor($item->size) : $product->totalStock();
                    if ($stock < $item->qty) {
                        $label = $product->name.($item->size ? " (medida {$item->size})" : '');

                        throw new \RuntimeException("Stock insuficiente de {$label}.");
                    }
                    $total += $item->qty * (float) $product->price;
                }

                $order = Order::create([
                    'code' => 'RC-'.now()->format('ymd').strtoupper(uniqid()),
                    'user_id' => $request->user()->id,
                    'status' => Order::STATUS_APARTADO,
                    'total' => round(max(0, $total - $discount), 2),
                    'discount' => $discount,
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code,
                    'notes' => $notes ?: null,
                    'expires_at' => now()->addDays(Order::APARTADO_DIAS),
                ]);

                foreach ($items as $item) {
                    $product = $fresh->get($item->product_id);
                    if (! $product) {
                        continue;
                    }

                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'brand' => $product->brand,
                        'size' => $item->size,
                        'qty' => $item->qty,
                        'price' => $product->price,
                        'image' => $product->image,
                    ]);

                    $sizes = $product->sizes ?? [];
                    $sizeKey = $item->size ?? '';
                    if (isset($sizes[$sizeKey])) {
                        $sizes[$sizeKey] = max(0, $sizes[$sizeKey] - $item->qty);
                        $product->update(['sizes' => $sizes]);
                    }
                }

                $this->cart->clear();

                if ($coupon) {
                    $coupon->increment('used_count');
                    $this->cart->removeCoupon();
                }

                return $order;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('orders.mine')->with('success', "Artículo apartado. Tenés hasta el {$order->expires_at->format('d/m H:i')} para retirarlo.");
    }

    public function mine(Request $request): Response
    {
        return Inertia::render('Orders/Index', [
            'orders' => $request->user()->orders()
                ->with('items')
                ->latest()
                ->get(),
        ]);
    }

    public function show(Order $order): Response
    {
        abort_unless($order->user_id === auth()->id() || auth()->user()?->isAdmin(), 403);
        $order->load('items');

        return Inertia::render('Orders/Show', [
            'order' => $order,
        ]);
    }

    /**
     * El cliente puede cancelar un apartado activo (libera stock).
     */
    public function cancel(Order $order): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);

        if (! $order->isActiveApartado()) {
            return back()->with('error', 'Este apartado ya no está activo.');
        }

        $order->load('items.product');

        foreach ($order->items as $item) {
            if ($item->product_id) {
                $sizeKey = $item->size ?? '';
                $sizes = $item->product->sizes ?? [];
                if (isset($sizes[$sizeKey])) {
                    $sizes[$sizeKey] += $item->qty;
                    $item->product->update(['sizes' => $sizes]);
                }
            }
        }

        $order->update(['status' => Order::STATUS_CANCELADO]);

        return back()->with('success', 'Apartado cancelado y stock liberado.');
    }
}
