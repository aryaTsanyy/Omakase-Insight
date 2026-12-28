<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    // GET /api/reviews : hanya ulasan yang disetujui
    public function index(Request $request): AnonymousResourceCollection
{
    // Supaya kesalahan validasi selalu berbentuk JSON 422, juga saat dibuka di browser.
    $request->headers->set('Accept', 'application/json');

    $validated = $request->validate([
        'rating' => ['nullable', 'integer', 'between:1,5'],
    ]);

    $reviews = Review::approved()
        ->with(['user', 'reservation'])
        ->when($validated['rating'] ?? null, fn ($query, $rating) => $query->where('rating', $rating))
        ->latest('approved_at')
        ->get();

    return ReviewResource::collection($reviews);
}
}
