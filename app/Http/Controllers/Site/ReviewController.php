<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    // What guests say (publik)
    public function index(): View
    {
        $reviews = Review::approved()
            ->with(['user', 'reservation'])
            ->latest('approved_at')
            ->paginate(9);

        $average = Review::approved()->avg('rating');
        $total = Review::approved()->count();

        return view('site.reviews.index', compact('reviews', 'average', 'total'));
    }

    // Form tulis ulasan (khusus member)
    public function create(Request $request, Reservation $reservation): View
    {
        $reservation->load('guest');

        abort_unless(Review::canBeReviewedBy($reservation, $request->user()), 403);

        return view('site.reviews.create', compact('reservation'));
    }

    public function store(StoreReviewRequest $request): RedirectResponse
    {
        Review::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        return redirect()->route('site.reviews.thanks');
    }

    public function thanks(): View
    {
        return view('site.reviews.thanks');
    }
    
 public function mine(Request $request): View
{
    $user = $request->user();

    $pendingVisits = $user->reservations()
        ->where('attendance', 'present')
        ->whereDoesntHave('review')
        ->latest('date')
        ->get();

    $myReviews = Review::where('user_id', $user->id)
        ->with('reservation')
        ->latest()
        ->get();

    return view('site.reviews.mine', compact('pendingVisits', 'myReviews'));
}
}
