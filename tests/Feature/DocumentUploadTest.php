<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Pemohon', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Penilai', 'guard_name' => 'web']);
        Storage::fake('local');
    }

    public function test_pemohon_can_upload_document_to_draft_project()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'Test',
            'project_number' => 'PRJ-100',
            'year' => 2026,
            'status' => 'Draft',
        ]);

        $file = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');

        $response = $this->actingAs($pemohon)->post("/projects/{$project->id}/documents", [
            'document' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('documents', [
            'project_id' => $project->id,
            'file_name' => 'document.pdf',
        ]);

        $document = $project->documents()->first();
        Storage::disk('local')->assertExists($document->file_path);
    }

    public function test_pemohon_cannot_upload_document_to_submitted_project()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'Test',
            'project_number' => 'PRJ-101',
            'year' => 2026,
            'status' => 'Submitted',
        ]);

        $file = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');

        $response = $this->actingAs($pemohon)->post("/projects/{$project->id}/documents", [
            'document' => $file,
        ]);

        $response->assertStatus(403);
    }

    public function test_penilai_can_download_document()
    {
        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');
        
        $penilai = User::factory()->create();
        $penilai->assignRole('Penilai');

        $project = Project::create([
            'user_id' => $pemohon->id,
            'title' => 'Test',
            'project_number' => 'PRJ-102',
            'year' => 2026,
            'status' => 'Submitted',
        ]);

        $file = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');
        $path = $file->store('documents', 'local');

        $document = $project->documents()->create([
            'file_name' => 'document.pdf',
            'file_path' => $path,
            'file_size' => 1000,
            'mime_type' => 'application/pdf',
        ]);

        $response = $this->actingAs($penilai)->get("/documents/{$document->id}/download");

        $response->assertStatus(200);
        $response->assertDownload('document.pdf');
    }

    public function test_unauthorized_user_cannot_download_document()
    {
        $pemohon1 = User::factory()->create();
        $pemohon1->assignRole('Pemohon');
        
        $pemohon2 = User::factory()->create();
        $pemohon2->assignRole('Pemohon');

        $project = Project::create([
            'user_id' => $pemohon1->id,
            'title' => 'Test',
            'project_number' => 'PRJ-103',
            'year' => 2026,
            'status' => 'Submitted',
        ]);

        $file = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');
        $path = $file->store('documents', 'local');

        $document = $project->documents()->create([
            'file_name' => 'document.pdf',
            'file_path' => $path,
            'file_size' => 1000,
            'mime_type' => 'application/pdf',
        ]);

        // Pemohon2 tries to download Pemohon1's document
        $response = $this->actingAs($pemohon2)->get("/documents/{$document->id}/download");

        $response->assertStatus(403);
    }
}
