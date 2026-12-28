<?php

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('panel kanan menampilkan ulasan yang dipilih admin', function () {
    $first = Review::factory()->create(['body' => 'Seduhannya tenang.', 'status' => 'pending']);
    $second = Review::factory()->create(['body' => 'Ruangannya hangat.', 'status' => 'approved']);

    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->get(route('admin.reviews.index', ['review' => $first->id]))
        ->assertOk()
        ->assertSee('Ulasan '.$first->user->name)
        ->assertSee(route('admin.reviews.update', $first))
        ->assertDontSee(route('admin.reviews.update', $second))
        ->assertSee('Menunggu persetujuan')
        ->assertSee('Belum dibalas');
});

test('balasan kosong menampilkan pesan di ulasan yang sama', function () {
    $review = Review::factory()->create(['status' => 'approved']);
    Review::factory()->create(['status' => 'approved']);

    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->from(route('admin.reviews.index', ['review' => $review->id]))
        ->followingRedirects()
        ->put(route('admin.reviews.update', $review), ['action' => 'reply', 'reply' => '', 'review_id' => $review->id])
        ->assertSee('Isi balasan terlebih dahulu.')
        ->assertSee('Ulasan '.$review->user->name);
});

test('halaman ulasan admin tetap rapi saat belum ada ulasan', function () {
    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->get(route('admin.reviews.index'))
        ->assertOk()
        ->assertSee('Belum ada ulasan di sini');
});
