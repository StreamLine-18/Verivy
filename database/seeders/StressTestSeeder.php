<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Project;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StressTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Starting Stress Test Seeder (10,000 Projects, 1000 Pemohon, 1000 Penilai)...');
        $this->command->info('This may take several minutes.');

        $pemohonRole = Role::firstOrCreate(['name' => 'Pemohon']);
        $penilaiRole = Role::firstOrCreate(['name' => 'Penilai']);

        // Generate 1000 Pemohon
        $this->command->info('Creating 1000 Pemohon...');
        $pemohonUsers = [];
        for ($i = 0; $i < 1000; $i++) {
            $pemohonUsers[] = [
                'name' => 'Pemohon ' . $i,
                'email' => 'pemohon' . $i . '@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        
        foreach (array_chunk($pemohonUsers, 500) as $chunk) {
            User::insert($chunk);
        }
        
        // Assign roles to new Pemohon
        $createdPemohons = User::where('email', 'like', 'pemohon%@test.com')->get();
        foreach ($createdPemohons as $user) {
            $user->assignRole($pemohonRole);
        }

        // Generate 1000 Penilai
        $this->command->info('Creating 1000 Penilai...');
        $penilaiUsers = [];
        for ($i = 0; $i < 1000; $i++) {
            $penilaiUsers[] = [
                'name' => 'Penilai ' . $i,
                'email' => 'penilai' . $i . '@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($penilaiUsers, 500) as $chunk) {
            User::insert($chunk);
        }
        
        $createdPenilais = User::where('email', 'like', 'penilai%@test.com')->get();
        foreach ($createdPenilais as $user) {
            $user->assignRole($penilaiRole);
        }

        // Generate 10000 Projects
        $this->command->info('Creating 10,000 Projects...');
        $statuses = ['Draft', 'Submitted', 'Revision', 'Approved', 'Rejected'];
        $pemohonIds = $createdPemohons->pluck('id')->toArray();
        
        for ($batch = 0; $batch < 20; $batch++) { // 20 batches of 500 = 10000
            $projects = [];
            for ($i = 0; $i < 500; $i++) {
                $projects[] = [
                    'user_id' => $pemohonIds[array_rand($pemohonIds)],
                    'title' => 'Project Stress Test ' . ($batch * 500 + $i),
                    'project_number' => 'PRJ-STRESS-' . Str::random(8) . '-' . ($batch * 500 + $i),
                    'description' => 'This is a generated project for stress testing.',
                    'year' => rand(2020, 2026),
                    'status' => $statuses[array_rand($statuses)],
                    'created_at' => now()->subDays(rand(1, 365)),
                    'updated_at' => now(),
                ];
            }
            Project::insert($projects);
            $this->command->info('Inserted batch ' . ($batch + 1) . ' of 20...');
        }

        $this->command->info('Stress Test Seeding Complete!');
    }
}
