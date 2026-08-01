<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
        ]);

        $pemohon = User::factory()->create([
            'name' => 'Akun Pemohon',
            'email' => 'pemohon@example.com',
            'password' => bcrypt('123'),
        ]);
        $pemohon->assignRole('Pemohon');

        $penilai = User::factory()->create([
            'name' => 'Akun Penilai',
            'email' => 'penilai@example.com',
            'password' => bcrypt('123'),
        ]);
        $penilai->assignRole('Penilai');
    }
}
