<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReviewAdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Reviews', [
            'reviews' => Review::with(['product:id,name,slug', 'user:id,name'])
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function toggle(Review $review): RedirectResponse
    {
        $review->update(['approved' => ! $review->approved]);

        return back()->with('success', $review->approved ? 'Reseña publicada.' : 'Reseña ocultada.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Reseña eliminada.');
    }
}
