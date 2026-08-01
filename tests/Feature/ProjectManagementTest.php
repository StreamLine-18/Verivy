<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Penilai', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Pemohon', 'guard_name' => 'web']);
    }

    public function test_pemohon_can_create_project()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        $response = $this->actingAs($pemohon)->post('/projects', [
            'title' => 'Test Project',
            'project_number' => 'PRJ-001',
            'description' => 'Test Description',
            'year' => 2026,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'title' => 'Test Project',
            'project_number' => 'PRJ-001',
            'status' => 'Draft',
            'user_id' => $pemohon->id
        ]);
    }

    public function test_pemohon_can_update_draft_project()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'Old Title',
            'project_number' => 'PRJ-002',
            'year' => 2025,
            'status' => 'Draft',
        ]);

        $response = $this->actingAs($pemohon)->put('/projects/' . $project->id, [
            'title' => 'Updated Title',
            'project_number' => 'PRJ-002',
            'year' => 2026,
            'description' => 'Updated desc'
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_pemohon_cannot_update_submitted_project()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'Old Title',
            'project_number' => 'PRJ-003',
            'year' => 2025,
            'status' => 'Submitted',
        ]);

        $response = $this->actingAs($pemohon)->put('/projects/' . $project->id, [
            'title' => 'Updated Title',
            'project_number' => 'PRJ-003',
            'year' => 2026,
        ]);

        $response->assertStatus(403);
    }

    public function test_pemohon_can_delete_draft_project()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'To Delete',
            'project_number' => 'PRJ-004',
            'year' => 2025,
            'status' => 'Draft',
        ]);

        $response = $this->actingAs($pemohon)->delete('/projects/' . $project->id);

        $response->assertRedirect();
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_penilai_cannot_create_project()
    {
        $penilai = User::factory()->create();
        $penilai->assignRole('Penilai');

        $response = $this->actingAs($penilai)->post('/projects', [
            'title' => 'Test Project',
            'project_number' => 'PRJ-005',
            'year' => 2026,
        ]);

        $response->assertStatus(403);
    }
}
