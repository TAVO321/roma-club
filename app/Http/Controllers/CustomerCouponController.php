<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerCouponController extends Controller
{
    /**
     * Cupones disponibles para el cliente: públicos o asignados a él.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $coupons = Coupon::with('users')
            ->active()
            ->notExpired()
            ->availableFor($user)
            ->latest()
            ->get()
            ->map(function (Coupon $coupon) use ($user) {
                $used = (int) $coupon->orders()
                    ->where('user_id', $user->id)
                    ->count();

                return [
                    'id' => $coupon->id,
                    'code' => $coupon->code,
                    'type' => $coupon->type,
                    'value' => $coupon->value,
                    'min_total' => $coupon->min_total,
                    'max_uses' => $coupon->max_uses,
                    'used_count' => $coupon->used_count,
                    'per_user' => $coupon->per_user,
                    'expires_at' => $coupon->expires_at,
                    'used_by_me' => $used,
                ];
            });

        return Inertia::render('Cupones/Index', [
            'coupons' => $coupons,
        ]);
    }
}
