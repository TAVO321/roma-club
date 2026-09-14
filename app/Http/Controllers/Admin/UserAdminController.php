<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\ApartadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::withCount('orders');

        if ($search = $request->input('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        return Inertia::render('Admin/Users', [
            'users' => $query->orderBy('id', 'desc')->paginate(12)->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:cliente,admin'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return back()->with('success', "Usuario «{$user->name}» actualizado.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'No podés eliminar tu propia cuenta.');
        }

        if ($user->isAdmin()) {
            return back()->with('error', 'No se puede eliminar a un administrador.');
        }

        $apartados = $user->orders()
            ->where('status', Order::STATUS_APARTADO)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get();

        foreach ($apartados as $order) {
            app(ApartadoService::class)->releaseStock($order->load('items.product'));
        }

        $user->delete();

        return back()->with('success', "Usuario «{$user->name}» eliminado.");
    }
}
