<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the sample accounts: 1 admin (PIN 000000) and 2 members,
     * one with a password already set and one still waiting to set it.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Owner Omakase',
            'email' => 'admin@omakase.test',
        ]);

        User::factory()->create([
            'name' => 'Member Contoh',
            'email' => 'member@omakase.test',
            'phone' => '6281200000001',
            'member_number' => 'OI-M-0001',
            'tier' => 'Regular',
        ]);

        User::factory()->withoutPassword()->create([
            'name' => 'Member Baru',
            'email' => 'member.baru@omakase.test',
            'phone' => '6281200000002',
            'member_number' => 'OI-M-0002',
            'tier' => 'Regular',
        ]);
    }
}
