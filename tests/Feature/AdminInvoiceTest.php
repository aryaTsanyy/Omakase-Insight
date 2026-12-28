<?php

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationFollowUp;
use App\Models\Seat;
use App\Models\User;
use Database\Seeders\SeatSeeder;
use Illuminate\Support\Carbon;

/*
| Invoice & follow up admin (Arya): daftar reservasi Omakase yang sisa pembayarannya belum lunas + catatan follow up.
*/

beforeEach(function () {
    $this->seed(SeatSeeder::class);
    $this->travelTo(Carbon::parse('2026-12-12 09:00')); // Sabtu
    $this->admin = User::factory()->admin()->create(['name' => 'Owner Omakase']);

    $this->invoice = function (string $name, string $date, string $seat, array $extra = []): Reservation {
        $session = OmakaseSession::whereDate('date', $date)->first()
            ?? OmakaseSession::factory()->create(['date' => $date, 'start_time' => '12:30:00', 'capacity' => 3]);
        $reservation = Reservation::factory()->omakase($session)->create([
            'guest_id' => Guest::factory()->create(['name' => $name])->id,
            'status' => Reservation::STATUS_CONFIRMED,
            'hold_expires_at' => null,
            ...$extra,
        ]);
        $reservation->seats()->attach(Seat::where('code', $seat)->value('id'));
        Payment::factory()->create(['reservation_id' => $reservation->id, 'amount' => 62500, 'paid_at' => now()->subDay()]);

        return $reservation;
    };

    $this->bima = ($this->invoice)('Bima Saputra', '2026-12-12', 'B2');
    $this->bima->guest->update(['phone' => '6281234567890']);
    $this->kirana = ($this->invoice)('Kirana Dewi', '2026-12-13', 'B1');
});

test('invoice hanya untuk admin yang sudah memasukkan PIN', function () {
    $this->get(route('admin.payments.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.payments.index'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.payments.index'))->assertRedirect(route('admin.pin.create'));
});

test('daftar berisi reservasi Omakase yang belum lunas mulai hari ini', function () {
    ($this->invoice)('Sudah Lunas', '2026-12-13', 'B2', ['payment_status' => 'paid']);
    ($this->invoice)('Sudah Batal', '2026-12-13', 'B3', ['status' => Reservation::STATUS_CANCELLED]);
    ($this->invoice)('Sesi Lewat', '2026-12-06', 'B3');
    Reservation::factory()->create(['guest_id' => Guest::factory()->create(['name' => 'Tamu Kafe'])->id]);

    $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSeeInOrder(['2 invoice', 'Rp 125.000', 'Bima Saputra', 'Kirana Dewi'])
        ->assertDontSee('Sudah Lunas')
        ->assertDontSee('Sudah Batal')
        ->assertDontSee('Sesi Lewat')
        ->assertDontSee('Tamu Kafe');
});

test('panel follow up menyiapkan pesan dan tautan WhatsApp', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.payments.show', $this->bima))
        ->assertOk()
        ->assertSee('Halo Kak Bima, ini Omakase Insight. Kami mengingatkan sesi Coffee Omakase Kakak hari ini pukul 12:30, kursi B2.')
        ->assertSee('Sisa pembayaran Rp 62.500 dapat dibayar langsung di tempat')
        ->assertSee('https://wa.me/6281234567890?text=', false)
        ->assertSee('DP Rp 62.500 diterima via QRIS');
});

test('nomor WhatsApp tidak valid mematikan tombol WhatsApp', function () {
    $this->bima->guest->update(['phone' => '12345']);

    $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.payments.show', $this->bima))
        ->assertOk()
        ->assertSee('Nomor WhatsApp tidak valid')
        ->assertDontSee('https://wa.me/', false);
});

test('tandai sudah dihubungi menyimpan pesan, admin, dan waktunya', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->post(route('admin.payments.follow-ups.store', $this->bima), ['message' => 'Halo Kak Bima, sampai ketemu siang ini.'])
        ->assertRedirect(route('admin.payments.show', $this->bima))
        ->assertSessionHas('success');

    $followUp = ReservationFollowUp::sole();
    expect($followUp->reservation_id)->toBe($this->bima->id)
        ->and($followUp->admin_id)->toBe($this->admin->id)
        ->and($followUp->message)->toBe('Halo Kak Bima, sampai ketemu siang ini.')
        ->and($followUp->contacted_at->toDateTimeString())->toBe('2026-12-12 09:00:00');

    $this->get(route('admin.payments.show', $this->bima))
        ->assertSee('Dihubungi 12 Des')
        ->assertSee('Dihubungi oleh Owner Omakase');
});

test('pesan follow up wajib diisi dan invoice harus masih belum lunas', function () {
    $this->actingAsAdminWithPin($this->admin);

    $this->post(route('admin.payments.follow-ups.store', $this->bima), ['message' => ''])
        ->assertSessionHasErrors(['message' => 'Isi pesan tidak boleh kosong.']);

    $this->bima->markPaidOnSite();
    $this->post(route('admin.payments.follow-ups.store', $this->bima), ['message' => 'Pesan yang cukup panjang'])
        ->assertSessionHasErrors('invoice');

    expect(ReservationFollowUp::count())->toBe(0);
});

test('invoice hilang dari daftar setelah ditandai lunas', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->post(route('admin.reservations.settle', $this->bima))
        ->assertSessionHasNoErrors();

    $this->get(route('admin.payments.index'))->assertDontSee('Bima Saputra')->assertSee('Kirana Dewi');
    $this->get(route('admin.payments.show', $this->bima))
        ->assertRedirect(route('admin.payments.index'))
        ->assertSessionHasErrors('invoice');
});
