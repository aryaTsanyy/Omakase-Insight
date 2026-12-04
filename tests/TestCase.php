<?php

namespace Tests;

use App\Http\Middleware\EnsurePinVerified;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Log in as the owner with the PIN already entered, so admin pages open directly.
     */
    public function actingAsAdminWithPin(?User $admin = null): static
    {
        return $this->actingAs($admin ?? User::factory()->admin()->create())
            ->withSession([EnsurePinVerified::SESSION_KEY => now()->toIso8601String()]);
    }
}
