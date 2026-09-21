<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerNoteController extends Controller
{
    public function index(Request $request): Response
    {
        $query = CustomerNote::query();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        return Inertia::render('Admin/CustomerNotes', [
            'notes' => $query->latest()->paginate(10)->withQueryString(),
            'filters' => $request->only(['status']),
            'counts' => [
                'pendiente' => CustomerNote::where('status', CustomerNote::STATUS_PENDIENTE)->count(),
                'comprado' => CustomerNote::where('status', CustomerNote::STATUS_COMPRADO)->count(),
                'descartado' => CustomerNote::where('status', CustomerNote::STATUS_DESCARTADO)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CustomerNote::create($this->validated($request));

        return back()->with('success', 'Nota registrada.');
    }

    public function update(Request $request, CustomerNote $note): RedirectResponse
    {
        $note->update($this->validated($request));

        return back()->with('success', 'Nota actualizada.');
    }

    public function destroy(CustomerNote $note): RedirectResponse
    {
        $note->delete();

        return back()->with('success', 'Nota eliminada.');
    }

    private function validated(Request $request): array
    {
        $creating = $request->isMethod('POST');

        return $request->validate([
            'item' => [$creating ? 'required' : 'sometimes', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:60'],
            'quantity' => ['nullable', 'string', 'max:40'],
            'contact' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'in:'.implode(',', [
                CustomerNote::STATUS_PENDIENTE,
                CustomerNote::STATUS_COMPRADO,
                CustomerNote::STATUS_DESCARTADO,
            ])],
        ], [
            'item.required' => 'El artículo es obligatorio.',
            'item.max' => 'El artículo no puede tener más de :max caracteres.',
            'status.in' => 'El estado seleccionado no es válido.',
        ]);
    }
}
