<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'Penilai', 'guard_name' => 'web']);
        Role::create(['name' => 'Pemohon', 'guard_name' => 'web']);
    }

    public function test_only_penilai_can_access_users_page()
    {
        $penilai = User::factory()->create();
        $penilai->assignRole('Penilai');

        $pemohon = User::factory()->create();
        $pemohon->assignRole('Pemohon');

        // Pemohon gets 403
        $response1 = $this->actingAs($pemohon)->get('/users');
        $response1->assertStatus(403);

        // Penilai gets 200
        $response2 = $this->actingAs($penilai)->get('/users');
        $response2->assertStatus(200);
        $response2->assertInertia(fn ($page) => $page
            ->component('UserManagement/Index')
            ->has('users.data', 2)
        );
    }

    public function test_penilai_can_create_new_user()
    {
        $penilai = User::factory()->create();
        $penilai->assignRole('Penilai');

        $response = $this->actingAs($penilai)->post('/users', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'role' => 'Pemohon',
            'status' => 'Aktif',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'status' => 'Aktif']);
        $newUser = User::where('email', 'new@example.com')->first();
        $this->assertTrue($newUser->hasRole('Pemohon'));
    }

    public function test_penilai_can_update_existing_user()
    {
        $penilai = User::factory()->create();
        $penilai->assignRole('Penilai');

        $user = User::factory()->create(['status' => 'Aktif']);
        $user->assignRole('Pemohon');

        $response = $this->actingAs($penilai)->put('/users/' . $user->id, [
            'name' => 'Updated Name',
            'email' => $user->email,
            'role' => 'Penilai',
            'status' => 'Non-Aktif',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Name', 'status' => 'Non-Aktif']);
        $this->assertTrue($user->fresh()->hasRole('Penilai'));
    }

    public function test_penilai_can_delete_user()
    {
        $penilai = User::factory()->create();
        $penilai->assignRole('Penilai');

        $user = User::factory()->create();

        $response = $this->actingAs($penilai)->delete('/users/' . $user->id);

        $response->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
