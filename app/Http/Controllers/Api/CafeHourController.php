<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CafeHourResource;
use App\Models\CafeHour;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CafeHourController extends Controller
{
    public function index(Request $request): CafeHourResource
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ], [
            'date.date' => 'Parameter tanggal (date) tidak valid.',
        ]);

        $date = ! empty($validated['date'])
            ? Carbon::parse($validated['date'], 'Asia/Jakarta')
            : Carbon::today('Asia/Jakarta');

        $hour = CafeHour::forDate($date)->first();

        if ($hour && ! isset($hour->date)) {
            $hour->setAttribute('date', $date->toDateString());
        }

        return new CafeHourResource($hour);
    }
}