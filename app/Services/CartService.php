<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class CartService
{
    private const TOKEN_SESSION_KEY = 'roma_cart_token';

    private const COUPON_SESSION_KEY = 'roma_coupon_code';

    private ?Collection $itemsCache = null;

    private bool $couponResolved = false;

    private ?Coupon $couponCache = null;

    public function __construct(private Request $request) {}

    /* ------------------------------------------------------------------ */
    /* Carrito */
    /* ------------------------------------------------------------------ */

    public function token(): ?string
    {
        if ($this->request->user()) {
            return null;
        }

        $token = session()->get(self::TOKEN_SESSION_KEY);
        if (! $token) {
            $token = bin2hex(random_bytes(16));
            session()->put(self::TOKEN_SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Filtra una query de CartItem por propietario (usuario o token de invitado).
     */
    public function cartScope(Builder $query): Builder
    {
        if ($user = $this->request->user()) {
            return $query->where('user_id', $user->id);
        }

        return $query->where('token', $this->token());
    }

    public function items(): Collection
    {
        if ($this->itemsCache !== null) {
            return $this->itemsCache;
        }

        $query = CartItem::query()
            ->with('product.brandRel')
            ->whereNotNull('product_id')
            ->orderBy('id');

        return $this->itemsCache = $this->cartScope($query)->get();
    }

    public function count(): int
    {
        $query = CartItem::whereNotNull('product_id')->where('qty', '>', 0);

        return (int) $this->cartScope($query)->sum('qty');
    }

    public function owns(CartItem $item): bool
    {
        if ($user = $this->request->user()) {
            return $item->user_id === $user->id;
        }

        return $item->token !== null && $item->token === $this->token();
    }

    public function add(Product $product, ?string $size, int $qty = 1): ?CartItem
    {
        if ($qty <= 0) {
            return null;
        }

        $size = $size ?: null;
        $item = $this->cartScope(
            CartItem::query()
                ->where('product_id', $product->id)
                ->where('size', $size),
        )->first();

        if ($item) {
            $item->update(['qty' => min($item->qty + $qty, max(1, $product->stockFor($size ?? '')))]);
        } else {
            $item = CartItem::create([
                'user_id' => $this->request->user()?->id,
                'token' => $this->request->user() ? null : $this->token(),
                'product_id' => $product->id,
                'size' => $size,
                'qty' => $qty,
            ]);
        }

        $this->itemsCache = null;

        return $item;
    }

    public function update(CartItem $item, int $qty): void
    {
        $item->update(['qty' => max(1, $qty)]);
        $this->itemsCache = null;
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
        $this->itemsCache = null;
    }

    public function clear(): void
    {
        $this->items()->each->delete();
        $this->itemsCache = null;
    }

    /* ------------------------------------------------------------------ */
    /* Cupones */
    /* ------------------------------------------------------------------ */

    public function couponCode(): ?string
    {
        $code = session()->get(self::COUPON_SESSION_KEY);

        return $code ? strtoupper(trim((string) $code)) : null;
    }

    public function coupon(): ?Coupon
    {
        if (! $this->couponResolved) {
            $this->couponResolved = true;

            $code = $this->couponCode();
            $coupon = $code ? Coupon::where('code', $code)->first() : null;

            $this->couponCache = $coupon?->isValid() ? $coupon : null;
        }

        return $this->couponCache;
    }

    /**
     * Intenta aplicar un cupon al carrito. Devuelve [bool, string?mensaje].
     */
    public function applyCoupon(string $code): array
    {
        $code = strtoupper(trim($code));
        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon) {
            return [false, 'El cupón no existe.'];
        }

        if (! $coupon->isValid()) {
            return [false, 'El cupón no está vigente.'];
        }

        $user = $this->request->user();

        if (! $coupon->isAvailableFor($user)) {
            return [false, 'Este cupón es solo para clientes seleccionados.'];
        }

        $subtotal = $this->subtotal();

        if ($coupon->min_total > 0 && $subtotal < $coupon->min_total) {
            return [false, "El cupón requiere un mínimo de \${$coupon->min_total}."];
        }

        if ($user) {
            $usesByUser = Order::where('user_id', $user->id)
                ->where('coupon_id', $coupon->id)
                ->count();
            if ($usesByUser >= $coupon->per_user) {
                return [false, 'Ya usaste este cupón en '.$coupon->per_user.' '.($coupon->per_user === 1 ? 'apartado' : 'apartados').'.'];
            }
        }

        session()->put(self::COUPON_SESSION_KEY, $code);

        $this->couponResolved = false;

        return [true, 'Cupón aplicado.'];
    }

    public function removeCoupon(): void
    {
        session()->forget(self::COUPON_SESSION_KEY);
        $this->couponResolved = false;
    }

    public function discount(): float
    {
        if (! $coupon = $this->coupon()) {
            return 0.0;
        }

        return round((float) $coupon->discountFor($this->subtotal()), 2);
    }

    public function total(): float
    {
        return round($this->subtotal() - $this->discount(), 2);
    }

    public function subtotal(): float
    {
        return $this->items()->sum(fn (CartItem $item) => $item->qty * (float) $item->product->price);
    }

    public function mergeGuestInto(User $user, ?string $token): void
    {
        if (! $token) {
            return;
        }

        $guestItems = CartItem::where('token', $token)->get();
        foreach ($guestItems as $guestItem) {
            $existing = CartItem::firstOrNew([
                'user_id' => $user->id,
                'product_id' => $guestItem->product_id,
                'size' => $guestItem->size,
            ]);
            $existing->qty = ($existing->exists ? $existing->qty : 0) + $guestItem->qty;
            $existing->user_id = $user->id;
            $existing->token = null;
            $existing->save();
            $guestItem->delete();
        }
    }
}
