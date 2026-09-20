<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Services\ApartadoService;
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

        $distinctProducts = $items->pluck('product_id')->filter()->unique()->count();

        if ($distinctProducts > Order::maxItemsPerApartado()) {
            return back()->with('error', 'Cada apartado puede tener hasta '.Order::maxItemsPerApartado().' productos distintos. Quitá algunos del carrito o hacé varios apartados.');
        }

        $apartadosActivos = Order::activeApartados()
            ->where('user_id', $request->user()->id)
            ->count();

        if ($apartadosActivos >= Order::maxActiveApartados()) {
            return back()->with('error', 'Ya tenés '.Order::maxActiveApartados().' apartados activos. Finalizá o dejá vencer uno antes.');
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
                    'expires_at' => now()->addDays(Order::apartadoDays()),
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
                        'image_webp' => $product->image_webp,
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
        $this->authorize('view', $order);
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
        $this->authorize('cancel', $order);

        $cancelled = DB::transaction(function () use ($order): bool {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->isActiveApartado()) {
                return false;
            }

            app(ApartadoService::class)->releaseStock($locked);
            $locked->update(['status' => Order::STATUS_CANCELADO]);

            return true;
        });

        if (! $cancelled) {
            return back()->with('error', 'Este apartado ya no está activo.');
        }

        return back()->with('success', 'Apartado cancelado y stock liberado.');
    }
}
