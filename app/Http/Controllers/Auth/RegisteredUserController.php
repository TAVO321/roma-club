<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'cliente',
        ]);

        $code = 'BIENVENIDA-'.Str::upper(Str::random(6));

        Coupon::create([
            'code' => $code,
            'type' => 'percent',
            'value' => 10,
            'min_total' => 0,
            'per_user' => 1,
            'active' => true,
            'expires_at' => now()->addDays(7),
        ]);

        event(new Registered($user));

        Auth::login($user);

        session()->flash('success', "¡Bienvenido a ROM'A CLUB! Tu cupón de 10% de descuento es: {$code} (válido 7 días en tu primer apartado).");

        return redirect(route('home', absolute: false));
    }
}
