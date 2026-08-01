<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'Pemohon', 'guard_name' => 'web']);
        Role::create(['name' => 'Penilai', 'guard_name' => 'web']);
    }

    public function test_pemohon_can_see_dashboard_metrics()
    {
        $user = User::factory()->create();
        $user->assignRole('Pemohon');

        Project::factory()->count(3)->create(['user_id' => $user->id, 'status' => 'Draft']);
        Project::factory()->count(2)->create(['user_id' => $user->id, 'status' => 'Approved']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('role', 'Pemohon')
            ->where('metrics.total', 5)
            ->where('metrics.draft', 3)
            ->where('metrics.approved', 2)
        );
    }

    public function test_penilai_can_see_dashboard_metrics()
    {
        $penilai = User::factory()->create();
        $penilai->assignRole('Penilai');
        
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        Project::factory()->count(4)->create(['user_id' => $pemohon->id, 'status' => 'Submitted']);
        Project::factory()->count(1)->create(['user_id' => $pemohon->id, 'status' => 'Approved']);

        $response = $this->actingAs($penilai)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('role', 'Penilai')
            ->where('metrics.total', 5)
            ->where('metrics.waiting_review', 4)
            ->where('metrics.approved', 1)
            ->has('charts')
        );
    }
}
