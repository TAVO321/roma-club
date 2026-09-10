<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\StockAlert;
use App\Services\ApartadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard(): InertiaResponse
    {
        $apartados = app(ApartadoService::class);
        $expiradosAhora = $apartados->expireOverdue();

        return Inertia::render('Admin/Dashboard', [
            'expiradosAhora' => $expiradosAhora,
            'stats' => [
                'products' => Product::count(),
                'active' => Product::where('active', true)->count(),
                'apartados' => Order::where('status', Order::STATUS_APARTADO)->count(),
                'apartadosActivos' => Order::where('status', Order::STATUS_APARTADO)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->count(),
                'ordersTotal' => Order::count(),
                'revenue' => Order::whereIn('status', [Order::STATUS_CONFIRMADO, Order::STATUS_ENVIADO, Order::STATUS_ENTREGADO])->sum('total'),
                'pendingAlerts' => StockAlert::where('status', StockAlert::STATUS_PENDIENTE)->count(),
                'pendingReviews' => Review::where('approved', false)->count(),
                'activeCoupons' => Coupon::where('active', true)->count(),
            ],
            'recentOrders' => Order::with('user:id,name')->with('items')->latest()->take(6)->get(),
            'lowStock' => Product::get()
                ->filter->totalStock()
                ->filter(fn (Product $p) => $p->totalStock() <= 3)
                ->take(8)->values(),
            'pendingAlerts' => StockAlert::with('product')->where('status', StockAlert::STATUS_PENDIENTE)
                ->latest()->take(5)->get()->map(fn (StockAlert $a) => [
                    'id' => $a->id,
                    'product' => $a->product?->name,
                    'size' => $a->size,
                    'whatsapp' => $a->contactNumber(),
                ]),
        ]);
    }

    public function products(Request $request): InertiaResponse
    {
        $query = Product::withCount('cartItems');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('brandRel', fn ($brand) => $brand->where('name', 'like', "%{$search}%"));
            });
        }

        return Inertia::render('Admin/Products', [
            'products' => $query->orderBy('id', 'desc')->paginate(12)->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    public function orders(Request $request): InertiaResponse
    {
        app(ApartadoService::class)->expireOverdue();

        $query = Order::with('user:id,name')->with('items');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where('code', 'like', "%{$search}%");
        }

        return Inertia::render('Admin/Orders', [
            'orders' => $query->latest()->paginate(10)->withQueryString(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order)
    {
        $status = $request->validate(['status' => ['required', 'in:'.implode(',', [
            Order::STATUS_APARTADO,
            Order::STATUS_CONFIRMADO,
            Order::STATUS_ENVIADO,
            Order::STATUS_ENTREGADO,
            Order::STATUS_CANCELADO,
            Order::STATUS_EXPIRADO,
        ])]])['status'];

        if ($status === Order::STATUS_CANCELADO || $status === Order::STATUS_EXPIRADO) {
            app(ApartadoService::class)->releaseStock($order);
        }

        $order->update(['status' => $status]);

        return back()->with('success', "Apartado marcado como «{$status}».");
    }

    public function renewOrder(Order $order): RedirectResponse
    {
        $renewed = app(ApartadoService::class)->renew($order);

        return back()->with($renewed ? 'success' : 'error', $renewed
            ? 'Apartado renovado por 2 días.'
            : 'El apartado ya no está activo y no puede renovarse.');
    }

    public function expireOrders(): RedirectResponse
    {
        $count = app(ApartadoService::class)->expireOverdue();

        return back()->with('success', "Apartados vencidos expirados: {$count} (stock liberado).");
    }

    /* ------------------------------------------------------------------ */
    /* Exports */
    /* ------------------------------------------------------------------ */

    public function productsExport(): StreamedResponse
    {
        return Response::streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Nombre', 'Marca', 'Categoria', 'Genero', 'Precio', 'Stock total', 'Activo', 'Destacado']);
            foreach (Product::with('brandRel', 'categoryRel')->orderBy('id')->get() as $p) {
                fputcsv($handle, [
                    $p->id, $p->name, $p->brand, $p->category, $p->gender,
                    number_format((float) $p->price, 2), $p->totalStock(),
                    $p->active ? 'si' : 'no', $p->featured ? 'si' : 'no',
                ]);
            }
            fclose($handle);
        }, 'roma-club-productos-'.date('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function ordersExport(): StreamedResponse
    {
        return Response::streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Codigo', 'Cliente', 'Estado', 'Total', 'Descuento', 'Cupon', 'Creado', 'Vence', 'Items']);
            foreach (Order::with('user:id,name')->with('items')->latest()->get() as $o) {
                fputcsv($handle, [
                    $o->code, $o->user?->name, $o->status,
                    number_format((float) $o->total, 2), number_format((float) $o->discount, 2),
                    $o->coupon?->code, $o->created_at?->format('Y-m-d H:i'),
                    $o->expires_at?->format('Y-m-d H:i'),
                    $o->items->map(fn ($i) => "{$i->product_name} x{$i->qty}".($i->size ? " (t.{$i->size})" : ''))->join(' | '),
                ]);
            }
            fclose($handle);
        }, 'roma-club-apartados-'.date('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }
}
