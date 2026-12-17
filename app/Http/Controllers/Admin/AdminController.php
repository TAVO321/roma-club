<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\CustomerNote;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\ApartadoService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard(): InertiaResponse
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'products' => Product::count(),
                'active' => Product::where('active', true)->count(),
                'apartados' => Order::where('status', Order::STATUS_APARTADO)->count(),
                'apartadosActivos' => Order::activeApartados()->count(),
                'ordersTotal' => Order::count(),
                'revenue' => Order::whereIn('status', Order::SOLD_STATUSES)->sum('total'),
                'pendingReviews' => Review::where('approved', false)->count(),
                'activeCoupons' => Coupon::where('active', true)->count(),
                'pendingNotes' => CustomerNote::where('status', CustomerNote::STATUS_PENDIENTE)->count(),
            ],
            'recentOrders' => Order::with('user:id,name')->with('items')->latest()->take(6)->get(),
            'pendingUsersCount' => User::where('role', 'cliente')->where('is_approved', false)->count(),
            'outOfStock' => Product::query()
                ->where('active', true)
                ->where('stock_total', '<=', 0)
                ->orderByDesc('id')
                ->take(8)
                ->with(['colorRel:id,name', 'colorsRel:id,name,hex', 'brandRel:id,name', 'categoryRel:id,name'])
                ->get(['id', 'name', 'stock_total', 'color_id']),
        ]);
    }

    public function products(Request $request): InertiaResponse
    {
        $query = Product::withCount('cartItems')
            ->with(['categories:id,name', 'brandRel:id,name', 'categoryRel:id,name', 'colorRel:id,name', 'colorsRel:id,name,hex']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('brandRel', fn ($brand) => $brand->where('name', 'like', "%{$search}%"));
            });
        }

        $products = $query->orderBy('id', 'desc')->paginate(12)->withQueryString();
        $products->getCollection()->each(fn (Product $product) => $product->makeVisible('purchase_price'));

        return Inertia::render('Admin/Products', [
            'products' => $products,
            'filters' => $request->only(['search']),
            'brands' => Brand::orderBy('name')->get(['id', 'name', 'logo']),
            'categories' => Category::orderBy('name')->get(['id', 'name', 'icon']),
            'colors' => Color::orderBy('name')->get(['id', 'name', 'hex']),
        ]);
    }

    public function orders(Request $request): InertiaResponse
    {
        $query = Order::with('user:id,name,phone')->with('items');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where('code', 'like', "%{$search}%");
        }

        return Inertia::render('Admin/Orders', [
            'orders' => $query->latest()->paginate(10)->withQueryString(),
            'filters' => $request->only(['search', 'status']),
            'overdue' => app(ApartadoService::class)->overdueSummary(),
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order): RedirectResponse
    {
        $status = $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
        ], [
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado seleccionado no es válido.',
        ])['status'];

        DB::transaction(function () use ($order, $status): void {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $locked) {
                return;
            }

            if ($locked->isActiveApartado() && in_array($status, Order::LOST_STATUSES, true)) {
                app(ApartadoService::class)->releaseStock($locked);
            }

            $locked->update(['status' => $status]);
        });

        return back()->with('success', "Apartado marcado como «{$status}».");
    }

    public function renewOrder(Order $order): RedirectResponse
    {
        $renewed = app(ApartadoService::class)->renew($order);

        return back()->with($renewed ? 'success' : 'error', $renewed
            ? 'Apartado renovado por '.Order::apartadoDays().' días.'
            : 'El apartado ya no está activo y no puede renovarse.');
    }

    public function expireOrders(): RedirectResponse
    {
        $count = app(ApartadoService::class)->expireOverdue();

        return back()->with('success', "Apartados vencidos expirados: {$count} (stock liberado).");
    }

    /* ------------------------------------------------------------------ */
    /* Reporte mensual */
    /* ------------------------------------------------------------------ */

    public function report(Request $request): InertiaResponse
    {
        $month = $this->normalizeMonth($request->input('month'));
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $data = $this->reportData($start, (clone $start)->endOfMonth());

        return Inertia::render('Admin/Report', [
            'month' => $month,
            'summary' => $data['summary'],
            'daily' => $data['daily'],
            'topSold' => $data['topSold'],
            'pedidos' => $data['pedidos'],
            'ofertas' => $data['ofertas'],
        ]);
    }

    public function reportExport(Request $request): StreamedResponse
    {
        [$start, $end, $label] = $this->reportPeriod($request);
        $data = $this->reportData($start, $end);

        return $this->streamCsv('roma-club-reporte-'.$label.'.csv', function ($handle) use ($label, $data) {
            fputcsv($handle, ["ROM'A CLUB — reporte ".$label]);
            fputcsv($handle, []);

            fputcsv($handle, ['Sección', 'Detalle', 'Valor']);
            $rows = [
                ['Ventas', 'Monto vendido', $data['summary']['soldMoney']],
                ['Ventas', 'Pedidos vendidos', $data['summary']['soldOrders']],
                ['Ventas', 'Unidades vendidas', $data['summary']['soldUnits']],
                ['Apartados', 'Apartados creados', $data['summary']['apartadoCount']],
                ['Apartados', 'Monto reservado', $data['summary']['apartadoMoney']],
                ['Apartados', 'Unidades apartadas', $data['summary']['apartadoUnits']],
                ['Ofertas', 'Productos en oferta', $data['summary']['offerCount']],
                ['Ofertas', 'Ahorro estimado por ofertas', $data['summary']['offerSaved']],
                ['Ventas perdidas', 'Cancelados/vencidos', $data['summary']['lostCount']],
                ['Ventas perdidas', 'Monto no concretado', $data['summary']['lostMoney']],
                ['Crecimiento', 'Productos nuevos', $data['summary']['newProducts']],
                ['Ganancia', 'Costo de lo vendido', $data['summary']['soldCost']],
                ['Ganancia', 'Ganancia estimada', $data['summary']['soldProfit']],
                ['Ganancia', 'Margen %', $data['summary']['soldMargin'] ?? ''],
            ];
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Ventas diarias']);
            fputcsv($handle, ['Día', 'Pedidos', 'Monto']);
            foreach ($data['daily'] as $d) {
                fputcsv($handle, [$d['date'], $d['pedidos'], $d['monto']]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Ventas por producto', 'Cantidad', 'Monto', 'Costo', 'Ganancia', 'Margen %']);
            foreach ($data['productSales'] as $item) {
                fputcsv($handle, [
                    $item['name'], $item['qty'], $item['total'],
                    $item['cost'] ?? '', $item['profit'] ?? '', $item['margin'] ?? '',
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Ventas por marca', 'Cantidad', 'Monto']);
            foreach ($data['brandSales'] as $item) {
                fputcsv($handle, [$item['brand'], $item['qty'], $item['total']]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Ventas por categoría', 'Cantidad', 'Monto']);
            foreach ($data['categorySales'] as $item) {
                fputcsv($handle, [$item['category'], $item['qty'], $item['total']]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Pedidos del período', 'Cliente', 'Estado', 'Total', 'Ítems', 'Creado']);
            foreach ($data['pedidos'] as $o) {
                fputcsv($handle, [$o['code'], $o['user'], $o['status'], $o['total'], $o['items'], $o['created']]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Cupones usados', 'Usos', 'Descuento total']);
            foreach ($data['coupons'] as $c) {
                fputcsv($handle, [$c['code'], $c['uses'], $c['discount']]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Ofertas activas', 'Precio', 'Antes', 'Descuento']);
            foreach ($data['ofertas'] as $item) {
                fputcsv($handle, [$item['name'], $item['price'], $item['compare'], $item['discount']]);
            }
        });
    }

    /**
     * Devuelve [inicio, fin] según el rango `from`/`to` si es válido, o el mes elegido.
     *
     * @return array{Carbon, Carbon, string}
     */
    private function reportPeriod(Request $request): array
    {
        $from = (string) $request->input('from');
        $to = (string) $request->input('to');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $start = Carbon::parse($from)->startOfDay();
            $end = Carbon::parse($to)->endOfDay();
            if ($start->gt($end)) {
                [$start, $end] = [$end, $start];
            }

            return [$start, $end, $from.'_'.$to];
        }

        $month = $this->normalizeMonth($request->input('month'));
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

        return [$start, (clone $start)->endOfMonth(), $month];
    }

    private function normalizeMonth(mixed $month): string
    {
        $month = (string) ($month ?? now()->format('Y-m'));

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)
            ? $month
            : now()->format('Y-m');
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     * @param  callable(OrderItem): string  $keyResolver
     * @param  callable(OrderItem): array  $labelResolver
     * @return Collection<int, array>
     */
    private function groupSalesBy($items, callable $keyResolver, callable $labelResolver): Collection
    {
        return $items->groupBy($keyResolver)
            ->map(function ($group) use ($labelResolver) {
                $total = round($group->sum(fn ($i) => $i->qty * (float) $i->price), 2);
                $hasAllCosts = $group->every(fn ($i) => $i->product && $i->product->purchase_price !== null);

                $cost = $hasAllCosts
                    ? round($group->sum(fn ($i) => $i->qty * (float) $i->product->purchase_price), 2)
                    : null;
                $profit = $cost !== null ? round($total - $cost, 2) : null;
                $margin = $cost !== null && $total > 0 ? round($profit / $total * 100, 1) : null;

                return [
                    ...$labelResolver($group->first()),
                    'qty' => $group->sum('qty'),
                    'total' => $total,
                    'cost' => $cost,
                    'profit' => $profit,
                    'margin' => $margin,
                ];
            })
            ->sortByDesc('total')
            ->values();
    }

    /**
     * @return array{summary: array, daily: array, topSold: array, productSales: array, brandSales: array, categorySales: array, pedidos: array, coupons: array, ofertas: array}
     */
    private function reportData(Carbon $start, Carbon $end): array
    {
        $soldOrders = Order::with(['items.product', 'coupon'])->whereIn('status', Order::SOLD_STATUSES)
            ->whereBetween('created_at', [$start, $end])->get();
        $apartados = Order::with('items.product')->where('status', Order::STATUS_APARTADO)
            ->whereBetween('created_at', [$start, $end])->get();
        $lostOrders = Order::with('items.product')->whereIn('status', Order::LOST_STATUSES)
            ->whereBetween('created_at', [$start, $end])->get();

        $soldItems = $soldOrders->flatMap->items;
        $apartadoItems = $apartados->flatMap->items;

        $ofertas = Product::with('brandRel')->whereColumn('compare_at_price', '>', 'price')->get();
        $offeredIds = $ofertas->pluck('id');
        $offerSales = $soldItems->whereIn('product_id', $offeredIds);
        $offerSaved = round($offerSales->sum(fn ($i) => max(0, (float) ($i->product?->compare_at_price ?? 0) - (float) $i->price) * $i->qty), 2);

        $grouped = $this->groupSalesBy(
            $soldItems,
            fn ($i) => $i->product_name,
            fn ($i) => ['name' => $i->product_name]
        );

        $topSold = $grouped->take(10);
        $productSales = $grouped;

        $brandSales = $this->groupSalesBy(
            $soldItems,
            fn ($i) => $i->brand ?: 'Sin marca',
            fn ($i) => ['brand' => $i->brand ?: 'Sin marca']
        );

        $productIds = $soldItems->pluck('product_id')->filter()->unique();
        $catNames = Product::with('categoryRel')->whereIn('id', $productIds)->get()->pluck('category', 'id');
        $categorySales = $soldItems->groupBy(fn ($i) => $catNames[$i->product_id] ?? 'Sin categoría')
            ->map(fn ($group) => [
                'category' => $group->first()->product_id
                    ? ($catNames[$group->first()->product_id] ?? 'Sin categoría')
                    : 'Sin categoría',
                'qty' => $group->sum('qty'),
                'total' => round($group->sum(fn ($i) => $i->qty * (float) $i->price), 2),
            ])
            ->sortByDesc('total')
            ->values();

        $byDay = $soldOrders->groupBy(fn (Order $o) => $o->created_at->format('Y-m-d'));
        $daily = [];
        $cursor = (clone $start)->startOfDay();
        while ($cursor->lte($end->copy()->startOfDay())) {
            $date = $cursor->format('Y-m-d');
            $orders = $byDay->get($date, collect());
            $daily[] = [
                'date' => $date,
                'label' => (string) $cursor->day,
                'pedidos' => $orders->count(),
                'monto' => round($orders->sum('total'), 2),
            ];
            $cursor->addDay();
        }

        $pedidos = Order::with(['user:id,name', 'items'])->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')->get()
            ->map(fn (Order $o) => [
                'code' => $o->code,
                'user' => $o->user?->name,
                'status' => $o->status,
                'total' => $o->total,
                'items' => $o->items->sum('qty'),
                'created' => $o->created_at?->format('d/m H:i'),
            ])
            ->values();

        $costedItems = $soldItems->filter(fn ($i) => $i->product && $i->product->purchase_price !== null);
        $costedRevenue = round($costedItems->sum(fn ($i) => $i->qty * (float) $i->price), 2);
        $soldCost = round($costedItems->sum(fn ($i) => $i->qty * (float) $i->product->purchase_price), 2);
        $soldProfit = round($costedRevenue - $soldCost, 2);
        $soldMargin = $costedRevenue > 0 ? round($soldProfit / $costedRevenue * 100, 1) : null;
        $costedUnits = (int) $costedItems->sum('qty');
        $costMissingUnits = max(0, (int) $soldItems->sum('qty') - $costedUnits);

        $couponSales = $soldOrders->filter(fn (Order $o) => $o->coupon_id);
        $coupons = $couponSales->groupBy(fn (Order $o) => $o->coupon?->code ?? '—')
            ->map(fn ($group) => [
                'code' => $group->first()->coupon?->code ?? '—',
                'uses' => $group->count(),
                'discount' => round($group->sum('discount'), 2),
            ])
            ->values();

        return [
            'summary' => [
                'soldMoney' => $soldOrders->sum('total'),
                'soldOrders' => $soldOrders->count(),
                'soldUnits' => $soldItems->sum('qty'),
                'apartadoCount' => $apartados->count(),
                'apartadoMoney' => $apartados->sum('total'),
                'apartadoUnits' => $apartadoItems->sum('qty'),
                'offerCount' => $ofertas->count(),
                'offerSaved' => $offerSaved,
                'lostCount' => $lostOrders->count(),
                'lostMoney' => $lostOrders->sum('total'),
                'newProducts' => Product::whereBetween('created_at', [$start, $end])->count(),
                'soldCost' => $soldCost,
                'soldProfit' => $soldProfit,
                'soldMargin' => $soldMargin,
                'costedUnits' => $costedUnits,
                'costMissingUnits' => $costMissingUnits,
            ],
            'daily' => $daily,
            'topSold' => $topSold,
            'productSales' => $productSales,
            'brandSales' => $brandSales,
            'categorySales' => $categorySales,
            'pedidos' => $pedidos,
            'coupons' => $coupons,
            'ofertas' => $ofertas->map(fn (Product $p) => [
                'name' => $p->name,
                'brand' => $p->brand,
                'price' => $p->price,
                'compare' => $p->compare_at_price,
                'discount' => round((float) $p->compare_at_price - (float) $p->price, 2),
            ]),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Exports */
    /* ------------------------------------------------------------------ */

    /**
     * Stream de un CSV con BOM UTF-8. `$writer` recibe el handle abierto.
     */
    private function streamCsv(string $filename, \Closure $writer): StreamedResponse
    {
        return Response::streamDownload(function () use ($writer) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            $writer($handle);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function productsExport(): StreamedResponse
    {
        return $this->streamCsv('roma-club-productos-'.date('Ymd-His').'.csv', function ($handle) {
            fputcsv($handle, ['ID', 'Nombre', 'Marca', 'Categoria', 'Precio', 'Precio compra', 'Margen', 'Stock total', 'Activo', 'Destacado']);
            Product::with('brandRel', 'categoryRel')->orderBy('id')->chunk(500, function ($products) use ($handle) {
                foreach ($products as $p) {
                    $hasCost = $p->purchase_price !== null;
                    $margin = $hasCost
                        ? number_format((float) $p->price - (float) $p->purchase_price, 2)
                        : '';

                    fputcsv($handle, [
                        $p->id, $p->name, $p->brand, $p->category,
                        number_format((float) $p->price, 2),
                        $hasCost ? number_format((float) $p->purchase_price, 2) : '',
                        $margin,
                        $p->totalStock(),
                        $p->active ? 'si' : 'no', $p->featured ? 'si' : 'no',
                    ]);
                }
            });
        });
    }

    public function ordersExport(): StreamedResponse
    {
        return $this->streamCsv('roma-club-apartados-'.date('Ymd-His').'.csv', function ($handle) {
            fputcsv($handle, ['Codigo', 'Cliente', 'Estado', 'Total', 'Descuento', 'Cupon', 'Creado', 'Vence', 'Items']);
            Order::with(['user:id,name', 'items', 'coupon'])->latest()->chunk(500, function ($orders) use ($handle) {
                foreach ($orders as $o) {
                    fputcsv($handle, [
                        $o->code, $o->user?->name, $o->status,
                        number_format((float) $o->total, 2), number_format((float) $o->discount, 2),
                        $o->coupon?->code, $o->created_at?->format('Y-m-d H:i'),
                        $o->expires_at?->format('Y-m-d H:i'),
                        $o->items->map(fn ($i) => "{$i->product_name} x{$i->qty}".($i->size ? " (med. {$i->size})" : ''))->join(' | '),
                    ]);
                }
            });
        });
    }
}
