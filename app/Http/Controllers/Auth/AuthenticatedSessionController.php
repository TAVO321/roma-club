<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Cookie;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): Response
    {
        $rememberedEmail = $request->cookie('remember_email');

        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'rememberedEmail' => $rememberedEmail,
            'rememberMe' => ! is_null($rememberedEmail),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $token = $request->user() ? null : session()->get('roma_cart_token');

        $request->authenticate();

        if ($token) {
            (new CartService($request))->mergeGuestInto($request->user(), $token);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('home', absolute: false))
            ->withCookie($this->rememberEmailCookie($request));
    }

    /**
     * Build the cookie that remembers the login email when "remember me" is used.
     */
    private function rememberEmailCookie(Request $request): Cookie
    {
        if (! $request->boolean('remember')) {
            return cookie()->forget('remember_email');
        }

        return cookie('remember_email', (string) $request->user()->email, (int) config('auth.guards.web.remember'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
