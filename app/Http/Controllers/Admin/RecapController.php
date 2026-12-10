<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecapRequest;
use App\Services\RevenueRecap;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap omzet admin (Figma "Admin / 09 Rekap Omzet" 128:2949): totals, chart and per-session breakdown for a range,
 * plus "Unduh rekap" as CSV.
 */
class RecapController extends Controller
{
    /**
     * The Rekap page for the chosen range (default Bulan ini).
     */
    public function index(RecapRequest $request, RevenueRecap $recap): View
    {
        [$from, $to] = $request->period();

        return view('admin.recap.index', $recap->build($from, $to) + [
            'from' => $from,
            'to' => $to,
            'ranges' => RecapRequest::RANGES,
            'rangeKey' => $request->rangeKey(),
            'rangeQuery' => $request->rangeQuery(),
        ]);
    }

    /**
     * "Unduh rekap": one CSV row per Omakase session in the range, then the totals.
     */
    public function export(RecapRequest $request, RevenueRecap $recap): StreamedResponse
    {
        [$from, $to] = $request->period();
        $data = $recap->build($from, $to);

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Jam', 'Reservasi', 'Kursi', 'Hadir', 'Total (Rp)', 'Belum lunas (Rp)']);

            foreach ($data['sessions'] as $session) {
                fputcsv($out, [
                    $session['starts_at']->toDateString(),
                    $session['starts_at']->format('H:i'),
                    $session['reservations'],
                    $session['seats'],
                    $session['present'],
                    $session['total'],
                    $session['unpaid'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['DP masuk', $data['totals']['dp']]);
            fputcsv($out, ['Sisa dibayar di tempat', $data['totals']['settled']]);
            fputcsv($out, ['Belum lunas', $data['totals']['unpaid']]);
            fputcsv($out, ['Total potensi', $data['totals']['potential']]);
            fputcsv($out, ['Reservasi Daily café', $data['cafe']['reservations']]);
            fclose($out);
        }, 'rekap-omakase-'.$from->toDateString().'_'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
