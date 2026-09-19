<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\StoreConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        $code = (string) Setting::get('whatsapp_code', config('services.whatsapp.code'));
        $number = (string) Setting::get('whatsapp_number', config('services.whatsapp.number'));

        return Inertia::render('Admin/Settings', [
            'whatsapp_code' => $code,
            'whatsapp_number' => Setting::normalizeNumber($number, $code),
            'store_name' => (string) Setting::get('store_name', config('app.name')),
            'currency' => StoreConfig::currency(),
            'countries' => StoreConfig::countries(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp_code' => ['required', 'string', 'regex:/^\+?\d{1,4}$/'],
            'whatsapp_number' => ['required', 'string', 'regex:/^\d{6,14}$/'],
            'store_name' => ['required', 'string', 'max:60'],
        ]);

        Setting::set('whatsapp_code', $data['whatsapp_code']);
        Setting::set('whatsapp_number', Setting::normalizeNumber($data['whatsapp_number'], $data['whatsapp_code']));
        Setting::set('store_name', trim($data['store_name']));

        return back()->with('success', 'Configuración guardada.');
    }
}
