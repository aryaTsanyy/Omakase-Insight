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

        $counts = [
            'all' => Review::count(),
            'pending' => Review::where('status', 'pending')->count(),
            'approved' => Review::where('status', 'approved')->count(),
            'hidden' => Review::where('status', 'hidden')->count(),
        ];

        $reviews = Review::with(['user', 'reservation'])
            ->when($tab !== 'all', fn ($query) => $query->where('status', $tab))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Rata-rata dari ulasan yang tampil di website.
        $average = Review::approved()->avg('rating');

        return view('admin.reviews.index', compact('reviews', 'tab', 'counts', 'average'));
    }

    /**
     * Satu method untuk tiga aksi: setujui, sembunyikan, balas.
     */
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
