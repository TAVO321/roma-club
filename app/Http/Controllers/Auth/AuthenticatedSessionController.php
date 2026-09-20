<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\StoreConfig;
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
        $rememberedLogin = $request->cookie('remember_login');

        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'rememberedLogin' => $rememberedLogin,
            'rememberMe' => ! is_null($rememberedLogin),
            'countries' => StoreConfig::countries(),
            'defaultCountryCode' => (string) Setting::get('whatsapp_code', config('services.whatsapp.code')),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $token = $request->user() ? null : session()->get('roma_cart_token');

        $request->authenticate();

        $user = $request->user();

        if ($token) {
            (new CartService($request))->mergeGuestInto($user, $token);
        }

        $request->session()->regenerate();

        if ($user && ! $user->isApproved()) {
            return redirect()
                ->route('verification.code')
                ->withCookie($this->rememberLoginCookie($request));
        }

        return redirect()
            ->intended(route('home', absolute: false))
            ->withCookie($this->rememberLoginCookie($request));
    }

    /**
     * Build the cookie that remembers the login identifier when "remember me" is used.
     */
    private function rememberLoginCookie(Request $request): Cookie
    {
        if (! $request->boolean('remember')) {
            return cookie()->forget('remember_login');
        }

        $login = $request->input('mode') === 'email'
            ? $request->input('email')
            : $request->input('country_code').$request->input('phone_number');

        return cookie('remember_login', (string) $login, (int) config('auth.guards.web.remember'));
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
