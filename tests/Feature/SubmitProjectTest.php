<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SubmitProjectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Pemohon', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Penilai', 'guard_name' => 'web']);
    }

    public function test_pemohon_cannot_submit_without_documents()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'Test',
            'project_number' => 'PRJ-200',
            'year' => 2026,
            'status' => 'Draft',
        ]);

        $response = $this->actingAs($pemohon)->post("/projects/{$project->id}/submit");

        // Should return redirect with errors since it failed validation
        $response->assertSessionHasErrors(['error']);
        $this->assertEquals('Draft', $project->fresh()->status);
    }

    public function test_pemohon_can_submit_with_documents()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'Test',
            'project_number' => 'PRJ-201',
            'year' => 2026,
            'status' => 'Draft',
        ]);

        // Attach a document
        $project->documents()->create([
            'file_name' => 'doc.pdf',
            'file_path' => 'path/doc.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf'
        ]);

        $response = $this->actingAs($pemohon)->post("/projects/{$project->id}/submit");

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertEquals('Submitted', $project->fresh()->status);
        $this->assertNotNull($project->fresh()->submitted_at);
    }

    public function test_penilai_cannot_submit_project()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');
        
        $penilai = User::factory()->create();
        $penilai->assignRole('Penilai');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'Test',
            'project_number' => 'PRJ-202',
            'year' => 2026,
            'status' => 'Draft',
        ]);

        $response = $this->actingAs($penilai)->post("/projects/{$project->id}/submit");

        $response->assertStatus(403);
    }
}
