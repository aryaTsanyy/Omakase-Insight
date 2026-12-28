<?php

declare(strict_types=1);

use App\Models\CafeHour;
use App\Models\CafeHourOverride;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\User;
use Database\Seeders\SeatSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

test('member biasa ditolak 403 saat mengakses halaman admin jadwal', function (): void {
    $member = User::factory()->create([
        'role' => 'member',
        'is_active' => true,
    ]);

    $this->actingAs($member)
        ->get(route('admin.schedule.index'))
        ->assertForbidden();
});

test('admin dengan PIN terverifikasi dapat melihat halaman jadwal dan menambah sesi Omakase baru', function (): void {
    $admin = User::factory()->create([
        'role' => 'admin',
        'is_active' => true,
    ]);

    $targetDate = Carbon::tomorrow('Asia/Jakarta')->toDateString();

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->get(route('admin.schedule.index'))
        ->assertOk();

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.schedule.store'), [
            'date' => $targetDate,
            'start_time' => '10:00',
            'brewer_name' => 'Raka Pratama',
            'shared_topic' => 'Eksplorasi Washed Ethiopia',
            'duration_minutes' => 75,
            'capacity' => 3,
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $session = OmakaseSession::query()
        ->whereDate('date', $targetDate)
        ->where('start_time', '10:00:00')
        ->first();

    expect($session)->not->toBeNull()
        ->and($session->brewer_name)->toBe('Raka Pratama')
        ->and($session->shared_topic)->toBe('Eksplorasi Washed Ethiopia');
});

test('admin ditolak saat menambahkan sesi Omakase pada tanggal dan jam yang sudah ada', function (): void {
    $admin = User::factory()->create([
        'role' => 'admin',
        'is_active' => true,
    ]);

    $targetDate = Carbon::tomorrow('Asia/Jakarta')->toDateString();

    OmakaseSession::query()->create([
        'date' => $targetDate,
        'start_time' => '12:30:00',
        'brewer_name' => 'Brewer Awal',
        'shared_topic' => 'Topik Awal',
        'duration_minutes' => 75,
        'capacity' => 3,
        'is_closed' => false,
    ]);

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.schedule.store'), [
            'date' => $targetDate,
            'start_time' => '12:30',
            'brewer_name' => 'Brewer Kedua',
            'shared_topic' => 'Topik Dobel',
        ]);

    $response->assertSessionHasErrors(['start_time']);
    expect(OmakaseSession::query()->whereDate('date', $targetDate)->count())->toBe(1);
});

test('endpoint publik API schedule mengembalikan daftar sesi dalam format JSON Resource', function (): void {
    $targetDate = Carbon::tomorrow('Asia/Jakarta')->toDateString();

    OmakaseSession::query()->create([
        'date' => $targetDate,
        'start_time' => '15:00:00',
        'brewer_name' => 'Nadia',
        'shared_topic' => 'Natural Anaerobic Tasting',
        'duration_minutes' => 75,
        'capacity' => 3,
        'is_closed' => false,
    ]);

    $this->getJson("/api/schedule?from={$targetDate}&to={$targetDate}")
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'date',
                    'start_time',
                    'duration_minutes',
                    'brewer_name',
                    'shared_topic',
                    'capacity',
                    'seats_available',
                    'is_closed',
                    'closed_reason',
                ],
            ],
        ])
        ->assertJsonPath('data.0.start_time', '15:00')
        ->assertJsonPath('data.0.brewer_name', 'Nadia');
});

test('kartu hari Omakase yang ditutup menampilkan Tutup dan jumlah reservasi yang perlu dihubungi tanpa menghapus reservasi', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    $closedSession = OmakaseSession::factory()->create([
        'date' => '2026-11-29',
        'start_time' => '10:00:00',
        'is_closed' => true,
    ]);
    $reservation = Reservation::factory()->omakase($closedSession)->create();
    Reservation::factory()->omakase($closedSession)->expiredHold()->create();

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->get(route('admin.schedule.index', ['week' => '2026-11-23']));

    $response->assertOk()
        ->assertSeeInOrder(['29', 'Omakase', 'Tutup', '1 reservasi perlu dihubungi'])
        ->assertDontSee('0 dari 1 sesi');
    $this->assertModelExists($reservation);
});

test('kartu hari Daily café yang libur menampilkan jumlah reservasi café yang perlu dihubungi', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    CafeHourOverride::factory()->create([
        'date' => '2026-11-24',
        'open_time' => null,
        'close_time' => null,
        'is_closed' => true,
        'preset' => 'Tutup',
    ]);
    Reservation::factory()->count(2)->create(['date' => '2026-11-24']);
    Reservation::factory()->create(['date' => '2026-11-24', 'status' => Reservation::STATUS_CANCELLED]);
    Reservation::factory()->create(['date' => '2026-11-25']);

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->get(route('admin.schedule.index', ['week' => '2026-11-23']));

    $response->assertOk()
        ->assertSeeInOrder(['Libur', 'Tutup', '2 reservasi perlu dihubungi'])
        ->assertDontSee('1 reservasi perlu dihubungi');
});

test('jam sesi Omakase yang ditutup dicoret dan jumlah sesi serta reservasi mengikuti data aktif', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    $morningSession = OmakaseSession::factory()->create(['date' => '2026-11-28', 'start_time' => '10:00:00']);
    OmakaseSession::factory()->create(['date' => '2026-11-28', 'start_time' => '12:30:00', 'is_closed' => true]);
    $afternoonSession = OmakaseSession::factory()->create(['date' => '2026-11-28', 'start_time' => '15:00:00']);
    Reservation::factory()->omakase($morningSession)->create();
    Reservation::factory()->omakase($afternoonSession)->create(['status' => Reservation::STATUS_CONFIRMED]);
    Reservation::factory()->omakase($afternoonSession)->create(['status' => Reservation::STATUS_CANCELLED]);
    Reservation::factory()->omakase($afternoonSession)->expiredHold()->create();

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->get(route('admin.schedule.index', ['week' => '2026-11-23']));

    $response->assertOk()
        ->assertSeeHtml('<s>12:30</s>')
        ->assertDontSeeHtml('<s>10:00</s>')
        ->assertDontSeeHtml('<s>15:00</s>')
        ->assertSeeInOrder(['2 dari 3 sesi', '2 reservasi'])
        ->assertDontSee('reservasi perlu dihubungi');
});

test('panel atur hari menampilkan kursi terisi per sesi dan peringatan untuk sesi yang ditutup', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    $openSession = OmakaseSession::factory()->create(['date' => '2026-11-28', 'start_time' => '10:00:00']);
    $closedSession = OmakaseSession::factory()->create(['date' => '2026-11-28', 'start_time' => '12:30:00', 'is_closed' => true]);
    Reservation::factory()->omakase($openSession)->create()->seats()->attach(Seat::factory()->bar()->count(2)->create());
    Reservation::factory()->omakase($closedSession)->count(2)->create();

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->get(route('admin.schedule.index', ['week' => '2026-11-23']));

    $response->assertOk()
        ->assertSee('2 dari 3 kursi terisi')
        ->assertSee('2 reservasi perlu dihubungi')
        ->assertSee(route('admin.schedule.toggle', $closedSession));
});

test('admin menutup satu sesi lewat toggle tanpa menghapus reservasinya', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    $session = OmakaseSession::factory()->create(['date' => '2026-11-28', 'start_time' => '12:30:00']);
    $reservation = Reservation::factory()->omakase($session)->create();

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->patch(route('admin.schedule.toggle', $session), ['_open_day' => '2026-11-28']);

    $response->assertRedirect(route('admin.schedule.index', ['week' => '2026-11-23']))
        ->assertSessionHas('open_day', '2026-11-28')
        ->assertSessionHas('success');
    expect($session->fresh()->is_closed)->toBeTrue();
    $this->assertModelExists($reservation);
});

test('admin membuka kembali sesi yang ditutup lewat toggle dan alasan tutup dihapus', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    $session = OmakaseSession::factory()->create([
        'date' => '2026-11-28',
        'start_time' => '12:30:00',
        'is_closed' => true,
        'closed_reason' => 'Kalibrasi bar',
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->patch(route('admin.schedule.toggle', $session))
        ->assertSessionHas('success');

    expect($session->fresh())
        ->is_closed->toBeFalse()
        ->closed_reason->toBeNull();
});

test('toggle ditolak untuk sesi yang tanggalnya sudah lewat', function (): void {
    $this->travelTo(Carbon::parse('2026-11-30 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    $session = OmakaseSession::factory()->create(['date' => '2026-11-28', 'start_time' => '10:00:00']);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->patch(route('admin.schedule.toggle', $session))
        ->assertSessionHas('error');

    expect($session->fresh()->is_closed)->toBeFalse();
});

test('tutup semua sesi hanya menutup sesi pada tanggal yang dipilih', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    $saturdaySessions = OmakaseSession::factory()->count(2)->sequence(
        ['date' => '2026-11-28', 'start_time' => '10:00:00'],
        ['date' => '2026-11-28', 'start_time' => '15:00:00'],
    )->create();
    $sundaySession = OmakaseSession::factory()->create(['date' => '2026-11-29', 'start_time' => '10:00:00']);
    $reservation = Reservation::factory()->omakase($saturdaySessions[0])->create();

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.schedule.close-day'), ['date' => '2026-11-28', '_open_day' => '2026-11-28']);

    $response->assertRedirect(route('admin.schedule.index', ['week' => '2026-11-23']))
        ->assertSessionHas('open_day', '2026-11-28')
        ->assertSessionHas('success');
    expect($saturdaySessions->map(fn (OmakaseSession $session) => $session->fresh()->is_closed)->all())->toBe([true, true])
        ->and($sundaySession->fresh()->is_closed)->toBeFalse();
    $this->assertModelExists($reservation);
});

test('jam café bisa diterapkan ke hari lain sekaligus', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.schedule.cafe-hours.save'), [
            'date' => '2026-11-26',
            'apply_dates' => ['2026-11-27', '2026-11-28'],
            'open_time' => '17:00',
            'close_time' => '22:00',
            'preset' => 'Malam',
        ]);

    $response->assertRedirect(route('admin.schedule.index', ['week' => '2026-11-23']))
        ->assertSessionHas('success');
    expect(CafeHourOverride::query()->orderBy('date')->get()->map(fn ($override) => [
        $override->date->toDateString(),
        substr((string) $override->open_time, 0, 5),
        substr((string) $override->close_time, 0, 5),
        $override->preset,
    ])->all())->toBe([
        ['2026-11-26', '17:00', '22:00', 'Malam'],
        ['2026-11-27', '17:00', '22:00', 'Malam'],
        ['2026-11-28', '17:00', '22:00', 'Malam'],
    ]);
});

test('dialog tutup hari ini menampilkan jumlah reservasi café hari ini yang perlu dihubungi', function (): void {
    $this->travelTo(Carbon::parse('2026-11-24 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    Reservation::factory()->count(3)->create(['date' => '2026-11-24']);
    Reservation::factory()->create(['date' => '2026-11-24', 'status' => Reservation::STATUS_CANCELLED]);

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->get(route('admin.schedule.index', ['week' => '2026-12-07']));

    $response->assertOk()
        ->assertSeeInOrder(['Tutup operasional hari ini?', '3 reservasi perlu dihubungi', 'Ya, tutup hari ini']);
});

test('pulihkan semua menghapus perubahan jam café hanya di minggu yang dipilih', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();
    $thisWeekOverrides = CafeHourOverride::factory()->count(2)->sequence(
        ['date' => '2026-11-24', 'is_closed' => true, 'open_time' => null, 'close_time' => null],
        ['date' => '2026-11-29'],
    )->create();
    $nextWeekOverride = CafeHourOverride::factory()->create(['date' => '2026-11-30']);

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.schedule.cafe-hours.reset-week'), ['week' => '2026-11-23']);

    $response->assertRedirect(route('admin.schedule.index', ['week' => '2026-11-23']))
        ->assertSessionHas('success');
    $thisWeekOverrides->each(fn ($override) => $this->assertModelMissing($override));
    $this->assertModelExists($nextWeekOverride);
});

test('sisa kursi di API berkurang sesuai jumlah kursi pada reservasi aktif', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

    $session = OmakaseSession::factory()->create([
        'date' => '2026-11-28',
        'start_time' => '10:00:00',
        'capacity' => 3,
        'is_closed' => false,
    ]);

    Reservation::factory()
        ->omakase($session)
        ->create()
        ->seats()
        ->attach(Seat::factory()->bar()->count(2)->create());

    $this->getJson('/api/schedule?from=2026-11-28&to=2026-11-28')
        ->assertOk()
        ->assertJsonPath('data.0.seats_available', 1);
});

test('hold yang sudah kedaluwarsa tidak mengurangi sisa kursi di API', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

    $session = OmakaseSession::factory()->create([
        'date' => '2026-11-28',
        'start_time' => '12:30:00',
        'capacity' => 3,
        'is_closed' => false,
    ]);

    Reservation::factory()
        ->omakase($session)
        ->expiredHold()
        ->create()
        ->seats()
        ->attach(Seat::factory()->bar()->count(2)->create());

    $this->getJson('/api/schedule?from=2026-11-28&to=2026-11-28')
        ->assertOk()
        ->assertJsonPath('data.0.seats_available', 3);
});

test('admin ditolak saat menambahkan sesi dengan kapasitas lebih dari 3 kursi', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.schedule.store'), [
            'date' => '2026-11-28',
            'start_time' => '10:00',
            'brewer_name' => 'Raka Pratama',
            'shared_topic' => 'Eksplorasi Washed Ethiopia',
            'duration_minutes' => 75,
            'capacity' => 10,
        ]);

    $response->assertSessionHasErrors(['capacity']);
    expect(OmakaseSession::query()->whereDate('date', '2026-11-28')->count())->toBe(0);
});

test('admin ditolak saat mengubah kapasitas di bawah jumlah kursi yang sudah terpesan', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();

    $session = OmakaseSession::factory()->create([
        'date' => '2026-11-28',
        'start_time' => '10:00:00',
        'capacity' => 3,
    ]);

    Reservation::factory()
        ->omakase($session)
        ->create()
        ->seats()
        ->attach(Seat::factory()->bar()->count(2)->create());

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.schedule.update', $session), [
            'date' => '2026-11-28',
            'start_time' => '10:00',
            'brewer_name' => $session->brewer_name,
            'shared_topic' => $session->shared_topic,
            'duration_minutes' => 75,
            'capacity' => 1,
        ]);

    $response->assertSessionHasErrors(['capacity']);
    expect($session->fresh()->capacity)->toBe(3);
});

test('admin ditolak saat mengubah tanggal atau jam sesi yang sudah memiliki reservasi aktif', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();

    $session = OmakaseSession::factory()->create([
        'date' => '2026-11-28',
        'start_time' => '10:00:00',
        'capacity' => 3,
    ]);

    Reservation::factory()
        ->omakase($session)
        ->create()
        ->seats()
        ->attach(Seat::factory()->bar()->count(1)->create());

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.schedule.update', $session), [
            'date' => '2026-11-29',
            'start_time' => '12:30',
            'brewer_name' => $session->brewer_name,
            'shared_topic' => $session->shared_topic,
            'duration_minutes' => 75,
            'capacity' => 3,
        ]);

    $response->assertSessionHasErrors(['date', 'start_time']);
    expect(Carbon::parse($session->fresh()->date)->toDateString())->toBe('2026-11-28')
        ->and(substr((string) $session->fresh()->start_time, 0, 5))->toBe('10:00');
});

test('admin tetap dapat mengubah topik sesi yang sudah memiliki reservasi aktif selama tanggal dan jam tidak berubah', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
    $admin = User::factory()->admin()->create();

    $session = OmakaseSession::factory()->create([
        'date' => '2026-11-28',
        'start_time' => '10:00:00',
        'shared_topic' => 'Topik Lama',
        'capacity' => 3,
    ]);

    Reservation::factory()
        ->omakase($session)
        ->create()
        ->seats()
        ->attach(Seat::factory()->bar()->count(1)->create());

    $response = $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.schedule.update', $session), [
            'date' => '2026-11-28',
            'start_time' => '10:00',
            'brewer_name' => $session->brewer_name,
            'shared_topic' => 'Topik Baru Diperbarui',
            'duration_minutes' => 75,
            'capacity' => 3,
        ]);

    $response->assertSessionHasNoErrors()
        ->assertSessionHas('success');
    expect($session->fresh()->shared_topic)->toBe('Topik Baru Diperbarui');
});

test('API cafe-hours mengembalikan jam biasa berdasarkan hari', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

    CafeHour::query()->updateOrCreate(
        ['day_of_week' => 4], // Kamis
        [
            'open_time' => '08:00:00',
            'close_time' => '19:00:00',
            'is_closed' => false,
        ]
    );

    // 2026-11-26 adalah hari Kamis (day_of_week = 4)
    $this->getJson('/api/cafe-hours?date=2026-11-26')
        ->assertOk()
        ->assertJsonPath('data.date', '2026-11-26')
        ->assertJsonPath('data.day_of_week', 4)
        ->assertJsonPath('data.open_time', '08:00')
        ->assertJsonPath('data.close_time', '19:00')
        ->assertJsonPath('data.is_closed', false);
});

test('API cafe-hours mengutamakan override pada tanggal khusus', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

    CafeHourOverride::factory()->create([
        'date' => '2026-12-26',
        'open_time' => '17:00:00',
        'close_time' => '22:00:00',
        'is_closed' => false,
        'preset' => 'Malam',
    ]);

    $this->getJson('/api/cafe-hours?date=2026-12-26')
        ->assertOk()
        ->assertJsonPath('data.open_time', '17:00')
        ->assertJsonPath('data.close_time', '22:00')
        ->assertJsonPath('data.is_closed', false)
        ->assertJsonPath('data.preset', 'Malam');
});

test('API cafe-hours tetap berjalan saat dipanggil tanpa parameter tanggal', function (): void {
    $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

    CafeHour::query()->updateOrCreate(
        ['day_of_week' => 5], // Jumat (2026-11-20)
        [
            'open_time' => '08:00:00',
            'close_time' => '19:00:00',
            'is_closed' => false,
        ]
    );

    $this->getJson('/api/cafe-hours')
        ->assertOk()
        ->assertJsonPath('data.date', '2026-11-20')
        ->assertJsonPath('data.is_closed', false);
});
function simpanSesi(string $date, string $time, array $extra = []): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.schedule.store'), ['date' => $date, 'start_time' => $time, 'brewer_name' => 'Raka', 'shared_topic' => 'Topik bebas', ...$extra]);
}

test('sesi mendadak dengan jam bebas langsung bisa dipesan tamu', function (): void {
    $this->seed(SeatSeeder::class);
    $this->travelTo(Carbon::parse('2026-12-28 16:30'));
    OmakaseSession::factory()->create(['date' => '2026-12-28', 'start_time' => '15:00:00', 'duration_minutes' => 75]);

    simpanSesi('2026-12-28', '16:58')->assertSessionHasNoErrors();
    $session = OmakaseSession::where('start_time', '16:58:00')->firstOrFail();

    $this->get(route('admin.schedule.index'))->assertSee('16:58');
    $this->get(route('site.reservations.create'))->assertSee('16:58')->assertSee('Afternoon');
    $this->get(route('site.reservations.seats', $session))->assertOk()->assertSee('16:58');
    $this->getJson(route('site.live'))
        ->assertJsonPath('bar', ['free' => 3, 'total' => 3, 'text' => 'Next omakase sitting: today, 16:58.']);

    $reservation = Reservation::factory()->omakase($session)->create(['status' => Reservation::STATUS_CONFIRMED]);
    expect($reservation->endsAt()->format('H:i'))->toBe('18:13')
        ->and($reservation->canBeCancelledByGuest())->toBeFalse();

    $this->travelTo(Carbon::parse('2026-12-28 17:05'));
    $this->getJson(route('site.live'))->assertJsonPath('bar.text', 'The 16:58 omakase sitting is in session.');
});

test('jam sesi yang bertumpuk dengan sesi lain ditolak', function (string $time, bool $isValid): void {
    $this->travelTo(Carbon::parse('2026-12-28 09:00'));
    OmakaseSession::factory()->create(['date' => '2026-12-29', 'start_time' => '15:00:00', 'duration_minutes' => 75]);

    $response = simpanSesi('2026-12-29', $time);

    $isValid
        ? $response->assertSessionHasNoErrors()
        : $response->assertSessionHasErrors(['start_time' => 'Bentrok dengan sesi 15:00–16:15. Pilih jam lain.']);
})->with([
    'ekor sesi lama' => ['16:14', false],
    'menabrak awal sesi' => ['13:46', false],
    'tepat setelah selesai' => ['16:15', true],
    'tepat sebelum mulai' => ['13:45', true],
]);

test('jam sesi yang tidak masuk akal ditolak', function (string $date, string $time): void {
    $this->travelTo(Carbon::parse('2026-12-28 17:00'));

    simpanSesi($date, $time)->assertSessionHasErrors('start_time');
    expect(OmakaseSession::count())->toBe(0);
})->with([
    'bukan jam' => ['2026-12-29', '25:10'],
    'teks' => ['2026-12-29', 'sore'],
    'sudah selesai hari ini' => ['2026-12-28', '15:00'],
    'melewati tengah malam' => ['2026-12-29', '23:30'],
]);

test('sesi yang sedang berjalan hari ini masih boleh ditambahkan', function (): void {
    $this->travelTo(Carbon::parse('2026-12-28 17:00'));

    simpanSesi('2026-12-28', '16:58')->assertSessionHasNoErrors();
});

test('admin mengubah jam sesi ke jam bebas tanpa dianggap bentrok dengan dirinya sendiri', function (): void {
    $this->travelTo(Carbon::parse('2026-12-28 09:00'));
    $session = OmakaseSession::factory()->create(['date' => '2026-12-29', 'start_time' => '15:00:00', 'duration_minutes' => 75]);
    OmakaseSession::factory()->create(['date' => '2026-12-29', 'start_time' => '18:00:00', 'duration_minutes' => 75]);

    $update = fn (string $time) => $this->actingAs(User::factory()->admin()->create())
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.schedule.update', $session), ['date' => '2026-12-29', 'start_time' => $time, 'brewer_name' => 'Raka', 'shared_topic' => 'Topik']);

    $update('15:20')->assertSessionHasNoErrors();
    expect($session->fresh()->start_time)->toBe('15:20:00');

    $update('17:30')->assertSessionHasErrors('start_time');
});
