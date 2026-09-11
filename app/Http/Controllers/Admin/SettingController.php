<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Settings', [
            'whatsapp_number' => (string) Setting::get('whatsapp_number', config('services.whatsapp.number')),
            'store_name' => (string) Setting::get('store_name', config('app.name')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp_number' => ['required', 'string', 'regex:/^\+?\d{7,15}$/'],
            'store_name' => ['required', 'string', 'max:60'],
        ]);

        Setting::set('whatsapp_number', $data['whatsapp_number']);
        Setting::set('store_name', trim($data['store_name']));

        return back()->with('success', 'Configuración guardada.');
    }
}
