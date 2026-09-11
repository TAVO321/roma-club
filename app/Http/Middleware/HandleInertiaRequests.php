<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $cart = new CartService($request);

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'cart' => [
                'count' => $request->user() || $request->hasSession()
                    ? $cart->count()
                    : 0,
            ],
            'whatsapp' => [
                'number' => (string) Setting::get('whatsapp_number', config('services.whatsapp.number')),
            ],
            'store' => [
                'name' => (string) Setting::get('store_name', config('app.name')),
            ],
        ];
    }
}
