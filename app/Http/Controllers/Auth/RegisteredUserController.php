<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Rules\PermittedEmailDomain;
use App\Services\StoreConfig;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
        return Inertia::render('Auth/Register', [
            'countries' => StoreConfig::countries(),
            'defaultCountryCode' => (string) Setting::get('whatsapp_code', config('services.whatsapp.code')),
        ]);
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
            'country_code' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
            'phone_number' => ['required', 'string', 'regex:/^\d{6,14}$/'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class, new PermittedEmailDomain],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'country_code.required' => 'El código de país es obligatorio.',
            'country_code.regex' => 'El código de país no es válido.',
            'phone_number.required' => 'El número de teléfono es obligatorio.',
            'phone_number.regex' => 'El número de teléfono debe contener entre 6 y 14 dígitos.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.unique' => 'Ese correo electrónico ya está registrado.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
        ]);

        $phone = $request->country_code.$request->phone_number;

        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone_number' => 'Este teléfono ya está registrado.',
            ]);
        }

        $user = User::create([
            'name' => $request->name,
            'phone' => $phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'cliente',
            'is_approved' => false,
        ]);

        $user->generateApprovalCode();

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('verification.code', absolute: false));
    }
}
