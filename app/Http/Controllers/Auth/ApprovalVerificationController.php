<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalVerificationController extends Controller
{
    /**
     * Show the approval code verification form.
     */
    public function create(): Response|RedirectResponse
    {
        if (Auth::guest()) {
            return redirect()->route('login');
        }

        if (Auth::user()?->isApproved()) {
            return redirect()->route('home');
        }

        return Inertia::render('Auth/VerifyApprovalCode');
    }

    /**
     * Verify the approval code and approve the user.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'El código es obligatorio.',
            'code.size' => 'El código debe tener 6 caracteres.',
        ]);

        if ($request->input('code') !== $user->approval_code) {
            throw ValidationException::withMessages([
                'code' => 'El código es incorrecto.',
            ]);
        }

        $user->update(['is_approved' => true]);

        return redirect()->route('home')->with('success', 'Tu cuenta fue verificada. ¡Bienvenido!');
    }

    /**
     * Regenerate the approval code for the current user.
     */
    public function resend(): RedirectResponse
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        if ($user->isApproved()) {
            return redirect()->route('home');
        }

        $user->generateApprovalCode();

        return back()->with('status', 'Se generó un nuevo código. Contactá al administrador para recibirlo.');
    }
}
