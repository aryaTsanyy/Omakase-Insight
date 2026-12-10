<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OmakaseSessionResource;
use App\Models\OmakaseSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class ScheduleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'from.date' => 'Parameter tanggal mulai (from) tidak valid.',
            'to.date' => 'Parameter tanggal akhir (to) tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir (to) tidak boleh lebih awal dari tanggal mulai (from).',
        ]);

        $from = ! empty($validated['from'])
            ? Carbon::parse($validated['from'], 'Asia/Jakarta')->toDateString()
            : Carbon::today('Asia/Jakarta')->toDateString();

        $query = OmakaseSession::query()
            ->withCount([
                'reservations as active_reservations_count' => fn ($q) => $q->whereIn('status', ['hold', 'confirmed']),
            ])
            ->whereDate('date', '>=', $from)
            ->orderBy('date')
            ->orderBy('start_time');

        if (! empty($validated['to'])) {
            $to = Carbon::parse($validated['to'], 'Asia/Jakarta')->toDateString();
            $query->whereDate('date', '<=', $to);
        }

        return OmakaseSessionResource::collection($query->get());
    }
}
