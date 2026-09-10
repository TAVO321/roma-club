<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockAlert;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class StockAlertAdminController extends Controller
{
    public function index(): Response
    {
        $alerts = StockAlert::with(['product:id,name,slug', 'user:id,name,phone'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $alerts->through(fn (StockAlert $a) => [
            'id' => $a->id,
            'product' => $a->product?->name,
            'slug' => $a->product?->slug,
            'size' => $a->size,
            'whatsapp' => $a->contactNumber(),
            'status' => $a->status,
            'created_at' => $a->created_at?->toDateTimeString(),
        ]);

        return Inertia::render('Admin/StockAlerts', [
            'alerts' => $alerts,
        ]);
    }

    public function markNotified(StockAlert $stockAlert): RedirectResponse
    {
        $stockAlert->update(['status' => StockAlert::STATUS_NOTIFICADO]);

        return back()->with('success', 'Aviso marcado como notificado.');
    }
}
