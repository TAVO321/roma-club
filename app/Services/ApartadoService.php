<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApartadoService
{
    /**
     * Marca como expirados los apartados vencidos y libera su stock.
     *
     * Corre dentro de una transacción y bloquea los apartados leídos, para que
     * la tarea programada y el botón del panel no procesen el mismo pedido a la
     * vez y liberen el stock dos veces.
     */
    public function expireOverdue(): int
    {
        return DB::transaction(function (): int {
            $orders = Order::query()
                ->where('status', Order::STATUS_APARTADO)
                ->where('expires_at', '<', now())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($orders as $order) {
                $this->releaseStock($order);
                $order->update(['status' => Order::STATUS_EXPIRADO]);
            }

            return $orders->count();
        });
    }

    /**
     * Cantidad de apartados vencidos y unidades de stock que se liberarían.
     *
     * @return array{orders: int, units: int}
     */
    public function overdueSummary(): array
    {
        $overdue = Order::query()
            ->where('status', Order::STATUS_APARTADO)
            ->where('expires_at', '<', now());

        return [
            'orders' => (clone $overdue)->count(),
            'units' => (int) OrderItem::query()
                ->whereIn('order_id', (clone $overdue)->select('orders.id'))
                ->sum('qty'),
        ];
    }

    /**
     * Renueva (extiende) un apartado activo por dias adicionales.
     */
    public function renew(Order $order, ?int $days = null): bool
    {
        $days ??= Order::apartadoDays();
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
     *
     * Debe ejecutarse dentro de una transacción: bloquea el producto para que
     * dos apartados del mismo artículo no se pisen el stock al liberarse a la
     * vez, y restaura la cantidad aunque la medida ya no exista (antes se
     * perdía en silencio).
     */
    public function releaseStock(Order $order): void
    {
        $items = $order->items()
            ->whereNotNull('product_id')
            ->orderBy('product_id')
            ->get();

        foreach ($items as $item) {
            $product = Product::query()
                ->whereKey($item->product_id)
                ->lockForUpdate()
                ->first();

            if (! $product) {
                continue;
            }

            $sizeKey = (string) ($item->size ?? '');
            $sizes = $product->sizes ?? [];

            if (! array_key_exists($sizeKey, $sizes)) {
                Log::warning('Apartado: se libera stock de una medida que ya no existe en el producto.', [
                    'product_id' => $product->id,
                    'size' => $sizeKey,
                    'qty' => $item->qty,
                ]);
            }

            $sizes[$sizeKey] = (int) ($sizes[$sizeKey] ?? 0) + (int) $item->qty;
            $product->update(['sizes' => $sizes]);
        }
    }
}
