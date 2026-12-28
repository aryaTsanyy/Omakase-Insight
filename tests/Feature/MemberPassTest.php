<?php

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\User;
use Database\Seeders\SeatSeeder;
use Illuminate\Support\Carbon;

/*
| Member Pass (Arya): kartu member, reservasi mendatang + batal, dan riwayat kunjungan.
*/

beforeEach(function () {
    $this->seed(SeatSeeder::class);
    $this->travelTo(Carbon::parse('2026-12-11 09:00'));

    $this->member = User::factory()->create(['name' => 'Alif Gibran', 'member_number' => 'OI-M-0007', 'tier' => 'Insight']);
    $this->guest = Guest::factory()->create(['user_id' => $this->member->id, 'name' => 'Alif Gibran']);

    $session = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '15:00:00', 'shared_topic' => 'Milk & Mind']);
    $this->upcoming = Reservation::factory()->omakase($session)->create([
        'guest_id' => $this->guest->id,
        'status' => Reservation::STATUS_CONFIRMED,
        'hold_expires_at' => null,
    ]);
    $this->upcoming->seats()->attach(Seat::where('code', 'B2')->value('id'));

    $past = OmakaseSession::factory()->create(['date' => '2026-12-05', 'start_time' => '10:00:00', 'shared_topic' => 'Cold Conversation']);
    $this->visit = Reservation::factory()->omakase($past)->present()->create(['guest_id' => $this->guest->id, 'payment_status' => 'paid']);
});

test('member pass hanya untuk yang sudah login, admin diarahkan ke dashboard', function () {
    $this->get(route('site.member.pass'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->admin()->create())->get(route('site.member.pass'))->assertRedirect(route('admin.dashboard'));
});

test('member pass menampilkan kartu, reservasi mendatang, dan kunjungan terakhir', function () {
    $this->actingAs($this->member)
        ->get(route('site.member.pass'))
        ->assertOk()
        ->assertSeeInOrder(['Alif Gibran', 'Insight Tier', 'OI-M-0007', '1 sitting', 'Milk & Mind', '15:00 · Brewer Bar B2', 'Batalkan', 'Cold Conversation', 'Keluar'])
        ->assertSee('Keluar');
});

test('member tanpa reservasi melihat halaman kosong', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('site.member.pass'))
        ->assertOk()
        ->assertSee('Belum ada kunjungan')
        ->assertDontSee('Milk & Mind');
});

test('member bisa membatalkan reservasinya dari member pass', function () {
    $this->actingAs($this->member)
        ->post(route('site.reservations.cancel', $this->upcoming), ['confirm' => 1])
        ->assertRedirect(route('site.reservations.manage', $this->upcoming));

    expect($this->upcoming->fresh()->status)->toBe(Reservation::STATUS_CANCELLED);
});

test('riwayat menampilkan status tiap reservasi dan tombol tulis ulasan', function () {
    Reservation::factory()->create(['guest_id' => $this->guest->id, 'date' => '2026-12-01', 'status' => Reservation::STATUS_CANCELLED]);
    $other = Reservation::factory()->present()->create(['date' => '2026-12-02']);

    $this->actingAs($this->member)
        ->get(route('site.member.history'))
        ->assertOk()
        ->assertSeeInOrder(['12 Des 2026', 'Mendatang', '5 Des 2026', 'Hadir', 'Tulis ulasan', '1 Des 2026', 'Dibatalkan'])
        ->assertDontSee(route('site.reviews.create', $other));
});

test('riwayat bisa disaring per layanan', function () {
    Reservation::factory()->create(['guest_id' => $this->guest->id, 'date' => '2026-12-01', 'attendance' => 'present']);

    $this->actingAs($this->member)
        ->get(route('site.member.history', ['service' => 'daily_cafe']))
        ->assertOk()
        ->assertSee('1 Des 2026')
        ->assertDontSee('12 Des 2026');

    $this->get(route('site.member.history', ['service' => 'ngawur']))->assertRedirect(route('site.member.history'));
});
