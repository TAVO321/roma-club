<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PermittedEmailDomain;
use App\Services\ApartadoService;
use Illuminate\Http\JsonResponse;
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
            'email' => ['nullable', 'email', 'max:120', 'unique:users,email,'.$user->id, new PermittedEmailDomain],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:cliente,admin'],
            'is_approved' => ['boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.unique' => 'Ese correo electrónico ya está registrado.',
            'role.required' => 'El rol es obligatorio.',
            'role.in' => 'El rol seleccionado no es válido.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['is_approved'] = $request->boolean('is_approved');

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

        $apartados = $user->orders()->activeApartados()->get();

        foreach ($apartados as $order) {
            app(ApartadoService::class)->releaseStock($order->load('items.product'));
        }

        $user->delete();

        return back()->with('success', "Usuario «{$user->name}» eliminado.");
    }

    public function sendApprovalCode(Request $request, User $user): JsonResponse
    {
        if ($user->isAdmin()) {
            return response()->json(['message' => 'Los administradores no requieren aprobación.'], 422);
        }

        if (empty($user->phone)) {
            return response()->json(['message' => 'El usuario no tiene teléfono registrado.'], 422);
        }

        $code = $user->generateApprovalCode();

        $message = "¡Hola {$user->name}! Tu código de aprobación para ROM'A CLUB es: {$code}. Ingresalo en la página para activar tu cuenta.";

        return response()->json([
            'code' => $code,
            'whatsapp_url' => "https://wa.me/{$user->phone}?text=".urlencode($message),
        ]);
    }
}
