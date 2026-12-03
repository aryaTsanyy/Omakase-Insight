<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\User;
use Illuminate\Database\Seeder;

class GuestSeeder extends Seeder
{
    /**
     * Seed guest data: the two sample members (linked by "Jadikan member") and several walk-in guests.
     */
    public function run(): void
    {
        $members = User::members()->get()->keyBy('email');

        foreach (['member@omakase.test', 'member.baru@omakase.test'] as $email) {
            $member = $members->get($email);

            if ($member === null) {
                continue;
            }

            Guest::create([
                'user_id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'email' => $member->email,
                'background' => 'Mahasiswa',
                'preferences' => ['Fruity', 'Manual brew'],
            ]);
        }

        $guests = [
            ['name' => 'Nadia Putri', 'phone' => '6281311110001', 'background' => 'Desainer grafis', 'preferences' => ['Floral', 'Filter']],
            ['name' => 'Bima Saputra', 'phone' => '6281311110002', 'background' => 'Software engineer', 'preferences' => ['Chocolatey']],
            ['name' => 'Kirana Dewi', 'phone' => '6281311110003', 'background' => 'Mahasiswa', 'preferences' => ['Fruity']],
            ['name' => 'Rara Anggraini', 'phone' => '6281311110004', 'background' => 'Penulis', 'preferences' => ['Nutty', 'Espresso']],
            ['name' => 'Dika Pratama', 'phone' => '6281311110005', 'background' => 'Fotografer', 'preferences' => []],
            ['name' => 'Alya Nurhaliza', 'phone' => '6281311110006', 'background' => 'Guru', 'preferences' => ['Manual brew']],
            ['name' => 'Farid Hakim', 'phone' => '6281311110007', 'background' => 'Barista rumahan', 'preferences' => ['Fruity', 'Filter']],
        ];

        foreach ($guests as $guest) {
            Guest::create([...$guest, 'email' => null]);
        }
    }
}
