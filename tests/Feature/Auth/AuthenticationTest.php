<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Sistem');
    }

    public function test_admin_can_authenticate_and_redirect_to_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_pengunjung_can_authenticate_and_redirect_to_home(): void
    {
        $pengunjung = User::factory()->create([
            'role' => 'pengunjung',
        ]);

        $response = $this->post('/login', [
            'email' => $pengunjung->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_pengunjung_cannot_access_dashboard_and_gets_403(): void
    {
        $pengunjung = User::factory()->create([
            'role' => 'pengunjung',
        ]);

        $response = $this->actingAs($pengunjung)->get('/dashboard');

        $response->assertStatus(403);
        $response->assertSee('Akses Ditolak');
    }

    public function test_admin_can_access_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Administrator');
    }

    public function test_kasir_can_access_dashboard(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
        ]);

        $response = $this->actingAs($kasir)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Kasir dan Loket');
    }

    public function test_owner_can_access_dashboard(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
        ]);

        $response = $this->actingAs($owner)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Owner (Monitoring Eksekutif)');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
