<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;

class ApartadoService
{
    /**
     * Marca como expirados los apartados vencidos y libera su stock.
     */
    public function expireOverdue(): int
    {
        $orders = Order::with('items.product')
            ->where('status', Order::STATUS_APARTADO)
            ->where('expires_at', '<', now())
            ->get();

        foreach ($orders as $order) {
            $this->releaseStock($order);
            $order->update(['status' => Order::STATUS_EXPIRADO]);
        }

        return $orders->count();
    }

    /**
     * Renueva (extiende) un apartado activo por dias adicionales.
     */
    public function renew(Order $order, int $days = 2): bool
    {
        if (! $order->isActiveApartado()) {
            return false;
        }

        $base = $order->expires_at && $order->expires_at->isFuture()
            ? $order->expires_at
            : now();

        $order->update([
            'expires_at' => $base->copy()->addDays($days),
            'status' => Order::STATUS_APARTADO,
        ]);

        return true;
    }

    /**
     * Devuelve al producto el stock retenido por el apartado.
     */
    public function releaseStock(Order $order): void
    {
        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $sizeKey = $item->size ?? '';
            $sizes = $item->product->sizes ?? [];
            if (isset($sizes[$sizeKey])) {
                $sizes[$sizeKey] += $item->qty;
                $item->product->update(['sizes' => $sizes]);
            }
        }
    }

    /**
     * Verifica si un producto tiene stock disponible para una medida.
     */
    public function hasStock(Product $product, ?string $size): bool
    {
        return $size ? $product->stockFor($size) > 0 : $product->totalStock() > 0;
    }
}
