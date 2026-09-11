<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Coupon::query();

        if ($search = $request->input('search')) {
            $query->where('code', 'like', "%{$search}%");
        }

        return Inertia::render('Admin/Coupons', [
            'coupons' => $query->latest()->paginate(12)->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->normalized($request);
        $data['code'] = Str::upper(str_replace(' ', '', $data['code']));

        Coupon::create($data);

        return back()->with('success', "Cupón «{$data['code']}» creado.");
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->normalized($request));

        return back()->with('success', "Cupón «{$coupon->code}» actualizado.");
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', "Cupón «{$coupon->code}» eliminado.");
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['active' => ! $coupon->active]);

        return back()->with('success', $coupon->active ? 'Cupón activado.' : 'Cupón desactivado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9 _-]+$/'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_total' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'per_user' => ['nullable', 'integer', 'min:1'],
            'active' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'code.regex' => 'El código solo admite letras, números, espacios, guiones y guiones bajos.',
        ]);
    }

    private function normalized(Request $request): array
    {
        $data = $this->validated($request);

        $data['min_total'] ??= 0;
        $data['per_user'] ??= 1;

        return $data;
    }
}
