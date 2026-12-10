<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    // GET /api/reviews : hanya ulasan yang disetujui
    public function index(): AnonymousResourceCollection
    {
        $reviews = Review::approved()
            ->with(['user', 'reservation'])
            ->latest('approved_at')
            ->get();

        return ReviewResource::collection($reviews);
    }
}
