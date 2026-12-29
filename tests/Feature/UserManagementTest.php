<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $owner;

    protected User $kasir;

    protected User $pengunjung;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'nama' => 'Admin Test',
            'email' => 'admin@test.com',
            'role' => 'admin',
        ]);

        $this->owner = User::factory()->create([
            'nama' => 'Owner Test',
            'email' => 'owner@test.com',
            'role' => 'owner',
        ]);

        $this->kasir = User::factory()->create([
            'nama' => 'Kasir Test',
            'email' => 'kasir@test.com',
            'role' => 'kasir',
        ]);

        $this->pengunjung = User::factory()->create([
            'nama' => 'Pengunjung Test',
            'email' => 'pengunjung@test.com',
            'role' => 'pengunjung',
        ]);
    }

    public function test_admin_can_view_users_list_with_add_button(): void
    {
        $response = $this->actingAs($this->admin)->get('/users');

        $response->assertStatus(200);
        $response->assertSee('Daftar Pengguna Sistem');
        $response->assertSee('Tambah Pengguna Baru');
    }

    public function test_owner_can_view_users_list_in_read_only_mode(): void
    {
        $response = $this->actingAs($this->owner)->get('/users');

        $response->assertStatus(200);
        $response->assertSee('Daftar Pengguna Sistem');
        $response->assertSee('Mode Pantau (Read-Only)');
        $response->assertDontSee('Tambah Pengguna Baru');
    }

    public function test_kasir_is_forbidden_from_users_list(): void
    {
        $response = $this->actingAs($this->kasir)->get('/users');

        $response->assertStatus(403);
    }

    public function test_pengunjung_is_forbidden_from_users_list(): void
    {
        $response = $this->actingAs($this->pengunjung)->get('/users');

        $response->assertStatus(403);
    }

    public function test_admin_can_create_new_user(): void
    {
        $response = $this->actingAs($this->admin)->post('/users', [
            'nama' => 'Petugas Baru',
            'email' => 'petugas.baru@test.com',
            'no_telepon' => '081234567899',
            'role' => 'kasir',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('user', [
            'email' => 'petugas.baru@test.com',
            'nama' => 'Petugas Baru',
            'role' => 'kasir',
        ]);

        $createdUser = User::where('email', 'petugas.baru@test.com')->first();
        $this->assertTrue(Hash::check('Secret123', $createdUser->password));
    }

    public function test_owner_cannot_access_create_user_route(): void
    {
        $response = $this->actingAs($this->owner)->get('/users/create');
        $response->assertStatus(403);

        $postResponse = $this->actingAs($this->owner)->post('/users', [
            'nama' => 'Hacker',
            'email' => 'hacker@test.com',
            'no_telepon' => '081234567899',
            'role' => 'admin',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);
        $postResponse->assertStatus(403);
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $target = User::factory()->create([
            'nama' => 'Old Name',
            'email' => 'old@test.com',
            'password' => Hash::make('original-password'),
            'role' => 'kasir',
        ]);

        $originalHash = $target->password;

        $response = $this->actingAs($this->admin)->put("/users/{$target->id}", [
            'nama' => 'Updated Name',
            'email' => 'updated@test.com',
            'no_telepon' => '089988776655',
            'role' => 'owner',
            'password' => '', // Dikosongkan
            'password_confirmation' => '',
        ]);

        $response->assertRedirect(route('users.index'));

        $target->refresh();
        $this->assertEquals('Updated Name', $target->nama);
        $this->assertEquals('updated@test.com', $target->email);
        $this->assertEquals('owner', $target->role);
        $this->assertEquals($originalHash, $target->password); // Password tetap
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $response = $this->actingAs($this->admin)->delete("/users/{$this->admin->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('user', [
            'id' => $this->admin->id,
        ]);
    }

    public function test_admin_can_delete_other_user(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAs($this->admin)->delete("/users/{$target->id}");

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('user', [
            'id' => $target->id,
        ]);
    }

    public function test_owner_cannot_delete_user(): void
    {
        $target = User::factory()->create();

        $response = $this->actingAs($this->owner)->delete("/users/{$target->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('user', [
            'id' => $target->id,
        ]);
    }

    public function test_kasir_can_access_own_profile(): void
    {
        $response = $this->actingAs($this->kasir)->get('/profile');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Akun Saya');
        $response->assertSee($this->kasir->nama);
    }

    public function test_pengunjung_can_access_own_profile(): void
    {
        $response = $this->actingAs($this->pengunjung)->get('/profile');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Akun Saya');
        $response->assertSee($this->pengunjung->nama);
    }
}
