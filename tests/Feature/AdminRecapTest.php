<?php

use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Collection;

/*
| Rekap omzet admin (Arya, feat/admin-rekap-pin): uang dari reservasi Omakase terkonfirmasi menurut tanggal kunjungan,
| Daily café dihitung terpisah, filter Minggu ini / Bulan ini / 3 bulan / rentang sendiri, dan Unduh rekap (CSV).
*/

beforeEach(function () {
    $this->travelTo('2026-12-10 09:00:00'); // Kamis; Minggu ini = 7–13 Des
    $this->admin = User::factory()->admin()->create();

    $morning = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '10:00:00', 'duration_minutes' => 75]);
    $noon = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '12:30:00', 'duration_minutes' => 75]);
    $november = OmakaseSession::factory()->create(['date' => '2026-11-28', 'start_time' => '10:00:00', 'duration_minutes' => 75]);
    $confirmed = ['status' => Reservation::STATUS_CONFIRMED, 'hold_expires_at' => null];

    // DP masuk, sisa belum dibayar.
    Reservation::factory()->omakase($morning)->create($confirmed + ['guest_count' => 2, 'total_amount' => 250000, 'dp_amount' => 125000]);
    // Lunas dan hadir.
    Reservation::factory()->omakase($noon)->create($confirmed + ['guest_count' => 1, 'total_amount' => 125000, 'dp_amount' => 62500, 'payment_status' => 'paid', 'attendance' => 'present']);
    // Masih hold: tidak dihitung.
    Reservation::factory()->omakase($noon)->create(['guest_count' => 1]);
    // Di luar Desember.
    Reservation::factory()->omakase($november)->create($confirmed + ['guest_count' => 3, 'total_amount' => 375000, 'dp_amount' => 187500, 'payment_status' => 'paid']);
    // Daily café: tanpa uang, hanya kehadiran.
    Reservation::factory()->present()->create(['date' => '2026-12-11', 'guest_count' => 2]);
});

test('rekap hanya untuk admin yang sudah memasukkan PIN', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.recap'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.recap'))->assertRedirect(route('admin.pin.create'));
});

test('Bulan ini menghitung DP, sisa, belum lunas, dan potensi dari Omakase terkonfirmasi saja', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.recap'))
        ->assertOk()
        ->assertSee('Rekap omzet')
        ->assertViewHas('rangeKey', 'bulan')
        ->assertViewHas('totals', [
            'dp' => 187500, 'dp_guests' => 3,
            'settled' => 62500, 'settled_guests' => 1,
            'unpaid' => 125000, 'unpaid_guests' => 2,
            'potential' => 375000, 'seats' => 3,
        ])
        ->assertViewHas('sessions', fn (Collection $sessions): bool => $sessions->map(fn (array $session): array => [
            $session['starts_at']->format('Y-m-d H:i'), $session['seats'], $session['present'],
        ])->all() === [['2026-12-12 10:00', 2, 0], ['2026-12-12 12:30', 1, 1]])
        ->assertViewHas('cafe', ['reservations' => 1, 'guests' => 2, 'present' => 1])
        ->assertViewHas('buckets', fn (Collection $buckets): bool => $buckets->count() === 5); // minggu Senin–Minggu dalam Desember
});

test('Minggu ini memakai satu batang per hari', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.recap', ['range' => 'minggu']))
        ->assertOk()
        ->assertViewHas('from', fn ($from): bool => $from->toDateString() === '2026-12-07')
        ->assertViewHas('buckets', fn (Collection $buckets): bool => $buckets->count() === 7
            && $buckets->sum('dp') === 187500
            && $buckets->pluck('dp')->filter()->count() === 1);
});

test('rentang sendiri memakai tanggal awal dan akhir', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.recap', ['from' => '2026-11-01', 'to' => '2026-11-30']))
        ->assertOk()
        ->assertViewHas('rangeKey', 'custom')
        ->assertViewHas('totals', fn (array $totals): bool => $totals['potential'] === 375000 && $totals['unpaid'] === 0)
        ->assertViewHas('cafe', fn (array $cafe): bool => $cafe['reservations'] === 0);
});

test('rentang tidak valid kembali ke rekap dengan pesan', function (array $query, string $field) {
    $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.recap', $query))
        ->assertRedirect(route('admin.recap'))
        ->assertSessionHasErrors($field);
})->with([
    'akhir sebelum awal' => [['from' => '2026-12-10', 'to' => '2026-12-01'], 'to'],
    'lebih dari setahun' => [['from' => '2025-01-01', 'to' => '2026-12-31'], 'to'],
    'chip tidak dikenal' => [['range' => 'tahun'], 'range'],
]);

test('Unduh rekap memberi CSV per sesi beserta total', function () {
    $response = $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.recap.export', ['range' => 'bulan']))
        ->assertOk()
        ->assertDownload('rekap-omakase-2026-12-01_2026-12-31.csv');

    expect($response->streamedContent())
        ->toContain('2026-12-12,10:00,1,2,0,250000,125000')
        ->toContain('2026-12-12,12:30,1,1,1,125000,0')
        ->toContain('"Total potensi",375000')
        ->not->toContain('2026-11-28');
});
