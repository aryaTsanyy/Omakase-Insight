<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReplyReviewRequest;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['pending', 'approved', 'hidden'], true)
            ? $request->query('tab')
            : 'all';

        $rating = in_array((int) $request->query('rating'), [1, 2, 3, 4, 5], true)
            ? (int) $request->query('rating')
            : null;

        $base = fn() => Review::query()
            ->when($rating, fn($query) => $query->where('rating', $rating));

        $counts = [
            'all' => $base()->count(),
            'pending' => $base()->where('status', 'pending')->count(),
            'approved' => $base()->where('status', 'approved')->count(),
            'hidden' => $base()->where('status', 'hidden')->count(),
        ];

        $reviews = $base()
            ->with(['user', 'reservation'])
            ->when($tab !== 'all', fn($query) => $query->where('status', $tab))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $average = Review::approved()->avg('rating');

        return view('admin.reviews.index', compact('reviews', 'tab', 'rating', 'counts', 'average'));
    }
    public function update(ReplyReviewRequest $request, Review $review): RedirectResponse
    {
        $data = $request->validated();

        switch ($data['action']) {
            case 'approve':
                $review->update([
                    'status' => 'approved',
                    'approved_at' => now(),
                ]);
                $message = 'Ulasan disetujui dan tampil di website.';
                break;

            case 'hide':
                $review->update([
                    'status' => 'hidden',
                    'approved_at' => null,
                ]);
                $message = 'Ulasan disembunyikan dari website.';
                break;

            default: // reply
                $review->update([
                    'reply' => $data['reply'],
                    'replied_at' => now(),
                ]);
                $message = 'Balasan berhasil disimpan.';
        }

        return back()->with('success', $message);
    }
    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return redirect()
            ->route('admin.reviews.index')
            ->with('success', 'Ulasan berhasil dihapus.');
    }
}
