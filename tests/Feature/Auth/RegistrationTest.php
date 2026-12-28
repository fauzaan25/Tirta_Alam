<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Registrasi Akun Pengunjung');
    }

    public function test_new_pengunjung_can_register(): void
    {
        $response = $this->post('/register', [
            'nama' => 'Pengunjung Baru',
            'email' => 'pengunjung.baru@example.com',
            'no_telepon' => '081234567899',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $this->assertAuthenticated();

        // Harus tersimpan sebagai role pengunjung
        $this->assertDatabaseHas('user', [
            'email' => 'pengunjung.baru@example.com',
            'nama' => 'Pengunjung Baru',
            'role' => 'pengunjung',
        ]);

        // Setelah registrasi, pengunjung diarahkan ke beranda pengunjung
        $response->assertRedirect('/');
    }

    public function test_registration_requires_valid_data(): void
    {
        $response = $this->post('/register', [
            'nama' => '',
            'email' => 'bukan-email',
            'no_telepon' => '',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $response->assertSessionHasErrors(['nama', 'email', 'no_telepon', 'password']);
    }
}
