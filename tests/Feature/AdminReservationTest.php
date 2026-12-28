<?php

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\User;
use App\Services\SeatStatus;
use Database\Seeders\SeatSeeder;

beforeEach(function () {
    $this->seed(SeatSeeder::class);

    // Sesi Omakase hari ini, pukul 23:00 supaya belum lewat saat tes berjalan.
    $this->today = OmakaseSession::factory()->create(['date' => today()->toDateString(), 'start_time' => '23:00:00', 'duration_minutes' => 60]);
    $this->later = OmakaseSession::factory()->create(['date' => today()->addDays(3)->toDateString(), 'start_time' => '10:00:00']);
});

/**
 * Confirmed Omakase reservation (DP paid) on a session, with one bar seat.
 */
function omakaseBooking(OmakaseSession $session, array $attributes = [], string $seat = 'B1'): Reservation
{
    $reservation = Reservation::factory()->omakase($session)->create([
        'status' => Reservation::STATUS_CONFIRMED,
        'hold_expires_at' => null,
        ...$attributes,
    ]);
    $reservation->seats()->attach(Seat::where('code', $seat)->value('id'));

    return $reservation;
}

test('halaman reservasi dan check-in hanya untuk admin yang sudah memasukkan PIN', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route($route))->assertRedirect(route('admin.pin.create'));
    $this->actingAsAdminWithPin()->get(route($route))->assertOk();
})->with(['admin.reservations.index', 'admin.check-in.index']);

test('daftar menampilkan reservasi 8 hari ke depan tanpa hold yang sudah lewat', function () {
    omakaseBooking($this->today, ['guest_id' => Guest::factory()->create(['name' => 'Bima Saputra'])->id]);
    Reservation::factory()->omakase($this->later)->expiredHold()->create(['guest_id' => Guest::factory()->create(['name' => 'Hold Lewat'])->id]);
    Reservation::factory()->create(['date' => today()->addDays(20)->toDateString(), 'guest_id' => Guest::factory()->create(['name' => 'Bulan Depan'])->id]);

    $this->actingAsAdminWithPin()
        ->get(route('admin.reservations.index'))
        ->assertOk()
        ->assertSee('Daftar reservasi')
        ->assertSee('Bima Saputra')
        ->assertSee('Belum lunas')
        ->assertDontSee('Hold Lewat')
        ->assertDontSee('Bulan Depan')
        ->assertSee('1 dari 1 reservasi');
});

test('filter chip Lunas, Belum lunas, dan Menunggu', function () {
    omakaseBooking($this->today, ['payment_status' => 'paid', 'guest_id' => Guest::factory()->create(['name' => 'Tamu Lunas'])->id]);
    omakaseBooking($this->today, ['guest_id' => Guest::factory()->create(['name' => 'Tamu Belum'])->id], 'B2');
    Reservation::factory()->omakase($this->later)->create(['guest_id' => Guest::factory()->create(['name' => 'Tamu Menunggu'])->id]);

    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)->get(route('admin.reservations.index', ['filter' => 'lunas']))
        ->assertSee('Tamu Lunas')->assertDontSee('Tamu Belum')->assertDontSee('Tamu Menunggu');
    $this->actingAsAdminWithPin($admin)->get(route('admin.reservations.index', ['filter' => 'belum-lunas']))
        ->assertSee('Tamu Belum')->assertDontSee('Tamu Lunas')->assertDontSee('Tamu Menunggu');
    $this->actingAsAdminWithPin($admin)->get(route('admin.reservations.index', ['filter' => 'menunggu']))
        ->assertSee('Tamu Menunggu')->assertDontSee('Tamu Lunas')->assertDontSee('Tamu Belum');
});

test('filter tidak dikenal ditolak dengan pesan Indonesia', function () {
    $this->actingAsAdminWithPin()
        ->get(route('admin.reservations.index', ['filter' => 'semuanya']))
        ->assertRedirect(route('admin.reservations.index'))
        ->assertSessionHasErrors(['filter' => 'Filter tidak dikenal. Pilih Semua, Belum lunas, Lunas, atau Menunggu.']);
});

test('pencarian menemukan reservasi dari nama, kode, atau nomor WhatsApp di tanggal mana pun', function () {
    $far = Reservation::factory()->create([
        'date' => today()->addDays(30)->toDateString(),
        'guest_id' => Guest::factory()->create(['name' => 'Kirana Dewi', 'phone' => '6281234567890'])->id,
    ]);
    $admin = User::factory()->admin()->create();

    foreach (['kirana', $far->code, '0812-3456-7890'] as $query) {
        $this->actingAsAdminWithPin($admin)->get(route('admin.reservations.index', ['q' => $query]))->assertSee('Kirana Dewi');
    }
});

test('drawer detail berisi kontak, tautan WhatsApp, dan pembayaran', function () {
    $reservation = omakaseBooking($this->today, ['guest_id' => Guest::factory()->create(['name' => 'Bima Saputra', 'phone' => '6281234567890'])->id], 'B2');

    $this->actingAsAdminWithPin()
        ->get(route('admin.reservations.show', $reservation->code))
        ->assertOk()
        ->assertSee('Detail reservasi')
        ->assertSee('Reservasi '.$reservation->code)
        ->assertSee('+62 812-3456-7890')
        ->assertSee('https://wa.me/6281234567890?text=', false)
        ->assertSee('B2 · Brewer Bar')
        ->assertSee('Rp 62.500')
        ->assertSee('Tandai lunas di tempat');
});

test('nomor WhatsApp tidak valid menonaktifkan tombol hubungi', function () {
    $reservation = omakaseBooking($this->today, ['guest_id' => Guest::factory()->create(['phone' => '12345'])->id]);

    $this->actingAsAdminWithPin()
        ->get(route('admin.reservations.show', $reservation->code))
        ->assertSee('Nomor WhatsApp tidak valid')
        ->assertDontSee('https://wa.me/', false);
});

test('tandai lunas di tempat mencatat pelunasan sisa pembayaran', function () {
    $reservation = omakaseBooking($this->today);

    $this->actingAsAdminWithPin()
        ->post(route('admin.reservations.settle', $reservation->code), ['filter' => 'belum-lunas'])
        ->assertRedirect(route('admin.reservations.show', ['reservation' => $reservation->code, 'filter' => 'belum-lunas']))
        ->assertSessionHas('success');

    expect($reservation->fresh()->payment_status)->toBe('paid');
    expect(Payment::where('reservation_id', $reservation->id)->sole())
        ->type->toBe('settlement')
        ->method->toBe('on_site')
        ->amount->toBe(62500)
        ->status->toBe('success');

    $this->actingAsAdminWithPin()
        ->post(route('admin.reservations.settle', $reservation->code))
        ->assertSessionHasErrors(['payment' => 'Reservasi ini sudah lunas.']);
});

test('kehadiran disimpan dari drawer, tapi tidak sebelum hari sesi atau saat masih hold', function () {
    $todayBooking = omakaseBooking($this->today);
    $laterBooking = omakaseBooking($this->later);
    $hold = Reservation::factory()->omakase($this->today)->create();
    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)
        ->patch(route('admin.reservations.update', $todayBooking->code), ['attendance' => 'present'])
        ->assertSessionHasNoErrors();
    expect($todayBooking->fresh())->attendance->toBe('present')->checked_in_at->not->toBeNull();

    $this->actingAsAdminWithPin($admin)
        ->patch(route('admin.reservations.update', $laterBooking->code), ['attendance' => 'present'])
        ->assertSessionHasErrors('attendance');

    $this->actingAsAdminWithPin($admin)
        ->patch(route('admin.reservations.update', $hold->code), ['attendance' => 'absent'])
        ->assertSessionHasErrors(['attendance' => 'Kehadiran hanya bisa diubah untuk reservasi yang sudah terkonfirmasi.']);

    $this->actingAsAdminWithPin($admin)
        ->patch(route('admin.reservations.update', $todayBooking->code), ['attendance' => 'datang'])
        ->assertSessionHasErrors(['attendance' => 'Status kehadiran harus Belum hadir, Hadir, atau Tidak hadir.']);
});

test('batalkan reservasi melepas kursi dan mengingatkan refund manual', function () {
    $reservation = omakaseBooking($this->today, [], 'B3');
    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)
        ->post(route('admin.reservations.cancel', $reservation->code))
        ->assertSessionHasErrors('confirm');

    $this->actingAsAdminWithPin($admin)
        ->post(route('admin.reservations.cancel', $reservation->code), ['confirm' => '1'])
        ->assertSessionHas('success', fn (string $message) => str_contains($message, 'Rp 62.500') && str_contains($message, 'WhatsApp'));

    expect($reservation->fresh())
        ->status->toBe(Reservation::STATUS_CANCELLED)
        ->cancelled_by->toBe('admin')
        ->cancelled_at->not->toBeNull();

    $seat = app(SeatStatus::class)->forSession($this->today)->firstWhere('code', 'B3');
    expect($seat['status'])->toBe(SeatStatus::AVAILABLE);

    $this->actingAsAdminWithPin($admin)
        ->post(route('admin.reservations.cancel', $reservation->code), ['confirm' => '1'])
        ->assertSessionHasErrors(['cancel' => 'Reservasi ini sudah dibatalkan.']);
});

test('tamu yang sudah check-in tidak bisa dibatalkan', function () {
    $reservation = omakaseBooking($this->today, ['attendance' => 'present', 'checked_in_at' => now()]);

    $this->actingAsAdminWithPin()
        ->post(route('admin.reservations.cancel', $reservation->code), ['confirm' => '1'])
        ->assertSessionHasErrors(['cancel' => 'Tamu sudah check-in, reservasi tidak bisa dibatalkan.']);
});

test('cek kode check-in: valid, tidak ditemukan, sudah dipakai, dan bukan hari ini', function () {
    $valid = omakaseBooking($this->today, ['guest_id' => Guest::factory()->create(['name' => 'Bima Saputra'])->id]);
    $used = omakaseBooking($this->today, ['attendance' => 'present', 'checked_in_at' => now()->setTime(12, 24), 'guest_id' => Guest::factory()->create(['name' => 'Nadia Putri'])->id], 'B2');
    $later = omakaseBooking($this->later);
    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)->get(route('admin.check-in.index', ['code' => strtolower($valid->code)]))
        ->assertOk()->assertSee('Bima Saputra')->assertSee('Kode valid')->assertSee('Tandai hadir &amp; lunas', false)->assertSee('Hanya tandai hadir');

    $this->actingAsAdminWithPin($admin)->get(route('admin.check-in.index', ['code' => 'OI-0101-99']))
        ->assertOk()->assertSee('Kode tidak ditemukan')->assertSee('Tidak ada reservasi dengan kode OI-0101-99');

    $this->actingAsAdminWithPin($admin)->get(route('admin.check-in.index', ['code' => $used->code]))
        ->assertOk()->assertSee('Sudah check-in')->assertSee('pukul 12:24')->assertSee('Batalkan check-in');

    $this->actingAsAdminWithPin($admin)->get(route('admin.check-in.index', ['code' => $later->code]))
        ->assertOk()->assertSee('Bukan jadwal hari ini');

    $this->actingAsAdminWithPin($admin)->get(route('admin.check-in.index'))
        ->assertSee('Check-in hari ini · 1 dari 2 tamu sudah hadir');
});

test('format kode check-in yang salah ditolak tanpa redirect berulang', function () {
    $this->actingAsAdminWithPin()
        ->get(route('admin.check-in.index', ['code' => 'OMK-1124']))
        ->assertRedirect(route('admin.check-in.index'))
        ->assertSessionHasErrors(['code' => 'Format kode pass: OI-MMDD-NN, contoh OI-1204-37.']);
});

test('check-in dengan klik: hadir dan lunas, atau hanya hadir', function () {
    $settle = omakaseBooking($this->today);
    $only = omakaseBooking($this->today, [], 'B2');
    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)
        ->post(route('admin.check-in.store', $settle->code), ['settle' => '1'])
        ->assertRedirect(route('admin.check-in.index', ['code' => $settle->code]));
    expect($settle->fresh())->attendance->toBe('present')->payment_status->toBe('paid')->checked_in_at->not->toBeNull();

    $this->actingAsAdminWithPin($admin)->post(route('admin.check-in.store', $only->code), ['settle' => '0']);
    expect($only->fresh())->attendance->toBe('present')->payment_status->toBe('unpaid');

    $this->actingAsAdminWithPin($admin)
        ->post(route('admin.check-in.store', $only->code), ['settle' => '0'])
        ->assertSessionHasErrors(['code' => 'Kode ini sudah dipakai untuk check-in.']);
});

test('check-in ditolak untuk sesi hari lain, hold, dan tanpa pilihan', function () {
    $later = omakaseBooking($this->later);
    $hold = Reservation::factory()->omakase($this->today)->create();
    $today = omakaseBooking($this->today);
    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)->post(route('admin.check-in.store', $later->code), ['settle' => '0'])
        ->assertSessionHasErrors('code');
    $this->actingAsAdminWithPin($admin)->post(route('admin.check-in.store', $hold->code), ['settle' => '0'])
        ->assertSessionHasErrors(['code' => 'DP belum dibayar, reservasi belum terkonfirmasi.']);
    $this->actingAsAdminWithPin($admin)->post(route('admin.check-in.store', $today->code))
        ->assertSessionHasErrors(['settle' => 'Pilih Tandai hadir & lunas atau Hanya tandai hadir.']);

    expect($later->fresh()->attendance)->toBe('pending');
});

test('batalkan check-in mengembalikan ke Belum hadir', function () {
    $reservation = omakaseBooking($this->today, ['attendance' => 'present', 'checked_in_at' => now()]);
    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)->delete(route('admin.check-in.destroy', $reservation->code))->assertSessionHasNoErrors();
    expect($reservation->fresh())->attendance->toBe('pending')->checked_in_at->toBeNull();

    $this->actingAsAdminWithPin($admin)->delete(route('admin.check-in.destroy', $reservation->code))
        ->assertSessionHasErrors(['code' => 'Tamu ini belum check-in.']);
});

test('API GET reservasi per kode tanpa nama dan nomor tamu', function () {
    $reservation = omakaseBooking($this->today, ['guest_id' => Guest::factory()->create(['name' => 'Bima Saputra', 'phone' => '6281234567890'])->id], 'B2');

    $response = $this->getJson(route('api.reservations.show', $reservation->code))
        ->assertOk()
        ->assertJsonPath('data.code', $reservation->code)
        ->assertJsonPath('data.service_type', 'omakase')
        ->assertJsonPath('data.seats', ['B2'])
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.payment_label', 'Belum lunas')
        ->assertJsonPath('data.remaining_amount', 62500);

    expect($response->getContent())->not->toContain('Bima')->not->toContain('6281234567890');

    $this->getJson('/api/reservations/OI-0101-99')->assertNotFound()->assertJson(['message' => 'Data tidak ditemukan.']);
});

test('popup check-in ada di halaman admin, kecuali di halaman Check-in sendiri', function () {
    $this->actingAsAdminWithPin()->get(route('admin.dashboard'))
        ->assertOk()->assertSee('data-check-in', false)->assertSee('aria-label="Check-in tamu"', false);

    $this->get(route('admin.check-in.index'))->assertOk()->assertDontSee('aria-label="Check-in tamu"', false);
});

test('popup check-in menerima isi hasil saja, lengkap dengan tamu yang belum hadir', function () {
    $waiting = omakaseBooking($this->today);
    $present = omakaseBooking($this->today, ['attendance' => 'present', 'checked_in_at' => now()], 'B2');
    $later = omakaseBooking($this->later);

    $this->actingAsAdminWithPin()->get(route('admin.check-in.index'), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'])
        ->assertOk()
        ->assertDontSee('<html', false)
        ->assertSee($waiting->code)
        ->assertDontSee($present->code)
        ->assertDontSee($later->code);
});

test('check-in yang gagal dari popup kembali ke hasil kode yang sama', function () {
    $present = omakaseBooking($this->today, ['attendance' => 'present', 'checked_in_at' => now()]);
    $waiting = omakaseBooking($this->today, [], 'B2');
    $this->actingAsAdminWithPin()->from(route('admin.dashboard'));

    $this->post(route('admin.check-in.store', $present->code), ['settle' => '0'])
        ->assertRedirect(route('admin.check-in.index', ['code' => $present->code]))->assertSessionHasErrors('code');
    $this->from(route('admin.dashboard'))->delete(route('admin.check-in.destroy', $waiting->code))
        ->assertRedirect(route('admin.check-in.index', ['code' => $waiting->code]))->assertSessionHasErrors('code');
});

test('kode pass boleh diketik tanpa OI dan tanda hubung', function () {
    $reservation = omakaseBooking($this->today);

    $this->actingAsAdminWithPin()->get(route('admin.check-in.index', ['code' => preg_replace('/\D/', '', $reservation->code)]))
        ->assertOk()->assertSee('Kode valid')->assertSee($reservation->code);
});
