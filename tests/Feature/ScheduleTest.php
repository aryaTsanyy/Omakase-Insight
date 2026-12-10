<?php

declare(strict_types=1);

use App\Models\OmakaseSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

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