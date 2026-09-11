<?php

namespace App\Http\Controllers\Auth;

// Google login deshabilitado (comentado) hasta tener un dominio propio
// y publicar la app en Google Cloud Console (OAuth). Para reactivarlo:
// 1. Descomentar este controlador, las rutas en routes/auth.php y el botón en Login.vue.
// 2. Configurar GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET / GOOGLE_REDIRECT_URI
//    y GOOGLE_ADMIN_EMAILS (admins autorizados por correo) en el entorno.
// 3. Agregar las Authorized redirect URIs del dominio en Google Console.
//
// use App\Http\Controllers\Controller;
// use App\Models\User;
// use Illuminate\Http\RedirectResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Support\Str;
// use Laravel\Socialite\Facades\Socialite;
//
// class GoogleController extends Controller
// {
//     public function redirect(): RedirectResponse
//     {
//         return Socialite::driver('google')->redirect();
//     }
//
//     public function callback(Request $request): RedirectResponse
//     {
//         try {
//             $googleUser = Socialite::driver('google')->user();
//         } catch (\Throwable) {
//             return redirect()->route('login')->withErrors([
//                 'email' => 'No fue posible iniciar sesión con Google. Inténtalo de nuevo.',
//             ]);
//         }
//
//         if ($googleUser === null || $googleUser->getEmail() === null) {
//             return redirect()->route('login')->withErrors([
//                 'email' => 'Google no proporcionó un correo válido para tu cuenta.',
//             ]);
//         }
//
//         $user = User::where('email', $googleUser->getEmail())->first();
//
//         if ($user === null) {
//             $user = User::create([
//                 'name' => $googleUser->getName() ?: $googleUser->getEmail(),
//                 'email' => $googleUser->getEmail(),
//                 'password' => Hash::make(Str::random(40)),
//                 'email_verified_at' => now(),
//             ]);
//         }
//
//         if (in_array(strtolower($googleUser->getEmail()), config('services.google.admin_emails'))) {
//             $user->role = 'admin';
//             $user->save();
//         }
//
//         Auth::login($user, true);
//         $request->session()->regenerate();
//
//         return redirect()->intended(route('home'));
//     }
// }
