<?php

namespace App\Http\Middleware;

use App\Models\Favorite;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\Festivity;
use App\Services\StoreConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $cart = new CartService($request);

        return [
            ...parent::share($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'festivity' => fn () => Festivity::meta(),
            'auth' => [
                'user' => $request->user(),
            ],
            'csrf_token' => fn () => $request->session()->token(),
            'favorites' => $request->user()
                ? Cache::remember("user.{$request->user()->id}.favorites", 60, fn () => Favorite::where('user_id', $request->user()->id)->pluck('product_id')->all())
                : [],
            'cart' => [
                'count' => $request->user() || $request->hasSession()
                    ? $cart->count()
                    : 0,
            ],
            'whatsapp' => [
                'number' => Setting::whatsappNumber(),
            ],
            'store' => [
                'name' => (string) Setting::get('store_name', config('app.name')),
            ],
            'currency' => StoreConfig::currency(),
            'order_statuses' => StoreConfig::statuses(),
            'catalog_icons' => StoreConfig::catalogIcons(),
            'pending_users_count' => $request->user()?->isAdmin()
                ? User::where('role', 'cliente')->where('is_approved', false)->count()
                : 0,
        ];
    }
}
