<?php

namespace Tests\Feature;

use App\Models\PembelianTiket;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiketManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $owner;

    protected User $kasir;

    protected User $pengunjung;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Test']);
        $this->owner = User::factory()->create(['role' => 'owner', 'nama' => 'Owner Test']);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'nama' => 'Kasir Test']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Pengunjung Test']);
    }

    public function test_admin_can_view_tikets_list_with_add_button(): void
    {
        Tiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'harga' => 20000,
            'keterangan' => 'Sudah termasuk asuransi.',
            'aktif' => true,
        ]);

        $response = $this->actingAs($this->admin)->get('/tikets');

        $response->assertStatus(200);
        $response->assertSee('Tiket Masuk Reguler');
        $response->assertSee('Tambah Jenis Tiket');
    }

    public function test_owner_and_kasir_can_view_tikets_in_read_only_mode(): void
    {
        Tiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'harga' => 20000,
            'aktif' => true,
        ]);

        foreach ([$this->owner, $this->kasir] as $user) {
            $response = $this->actingAs($user)->get('/tikets');
            $response->assertStatus(200);
            $response->assertSee('Tiket Masuk Reguler');
            $response->assertSee('Mode Lihat Saja (Read-Only)');
            $response->assertDontSee('Tambah Jenis Tiket');
        }
    }

    public function test_pengunjung_is_forbidden_from_dashboard_tikets(): void
    {
        $this->actingAs($this->pengunjung)->get('/tikets')->assertStatus(403);
    }

    public function test_admin_can_create_and_update_tiket(): void
    {
        $createResponse = $this->actingAs($this->admin)->post('/tikets', [
            'nama_tiket' => 'Tiket Akhir Pekan',
            'harga' => 25000,
            'keterangan' => 'Berlaku Sabtu dan Minggu.',
            'aktif' => '1',
        ]);

        $createResponse->assertRedirect(route('tikets.index'));

        $tiket = Tiket::where('nama_tiket', 'Tiket Akhir Pekan')->first();
        $this->assertNotNull($tiket);
        $this->assertTrue($tiket->aktif);

        $updateResponse = $this->actingAs($this->admin)->put("/tikets/{$tiket->id}", [
            'nama_tiket' => 'Tiket Akhir Pekan Spesial',
            'harga' => 22000,
            'keterangan' => 'Tarif baru.',
            // aktif tidak dikirim = nonaktif
        ]);

        $updateResponse->assertRedirect(route('tikets.index'));
        $tiket->refresh();
        $this->assertEquals('Tiket Akhir Pekan Spesial', $tiket->nama_tiket);
        $this->assertEquals(22000, (int) $tiket->harga);
        $this->assertFalse($tiket->aktif);
    }

    public function test_admin_can_toggle_tiket_aktif_status(): void
    {
        $tiket = Tiket::create([
            'nama_tiket' => 'Tiket Promo',
            'harga' => 15000,
            'aktif' => true,
        ]);

        $response = $this->actingAs($this->admin)->patch("/tikets/{$tiket->id}/toggle-aktif");
        $response->assertRedirect(route('tikets.index'));

        $tiket->refresh();
        $this->assertFalse($tiket->aktif);
    }

    public function test_admin_can_delete_unused_tiket(): void
    {
        $tiket = Tiket::create([
            'nama_tiket' => 'Tiket Belum Pernah Dibeli',
            'harga' => 10000,
            'aktif' => true,
        ]);

        $response = $this->actingAs($this->admin)->delete("/tikets/{$tiket->id}");

        $response->assertRedirect(route('tikets.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('tiket', ['id' => $tiket->id]);
    }

    public function test_deleting_tiket_with_existing_purchases_is_rejected_with_deactivation_suggestion(): void
    {
        $tiket = Tiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'harga' => 20000,
            'aktif' => true,
        ]);

        PembelianTiket::create([
            'kode_tiket' => 'TKT-TEST-0001',
            'user_id' => $this->pengunjung->id,
            'nama_pembeli' => $this->pengunjung->nama,
            'tiket_id' => $tiket->id,
            'jumlah' => 2,
            'total_harga' => 40000,
            'tanggal_kunjungan' => now()->toDateString(),
            'sumber' => 'online',
            'status' => 'terverifikasi',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        $response = $this->actingAs($this->admin)->delete("/tikets/{$tiket->id}");

        $response->assertRedirect(route('tikets.index'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('nonaktifkan', strtolower(session('error')));
        $this->assertDatabaseHas('tiket', ['id' => $tiket->id]);
    }

    public function test_non_admin_roles_cannot_mutate_tikets(): void
    {
        $tiket = Tiket::create([
            'nama_tiket' => 'Tiket Dilindungi',
            'harga' => 20000,
            'aktif' => true,
        ]);

        foreach ([$this->owner, $this->kasir, $this->pengunjung] as $user) {
            $this->actingAs($user)->get('/tikets/create')->assertStatus(403);
            $this->actingAs($user)->post('/tikets', [
                'nama_tiket' => 'Ilegal',
                'harga' => 5000,
            ])->assertStatus(403);
            $this->actingAs($user)->get("/tikets/{$tiket->id}/edit")->assertStatus(403);
            $this->actingAs($user)->put("/tikets/{$tiket->id}", [
                'nama_tiket' => 'Diubah Ilegal',
                'harga' => 5000,
            ])->assertStatus(403);
            $this->actingAs($user)->patch("/tikets/{$tiket->id}/toggle-aktif")->assertStatus(403);
            $this->actingAs($user)->delete("/tikets/{$tiket->id}")->assertStatus(403);
        }

        $this->assertDatabaseHas('tiket', ['id' => $tiket->id, 'nama_tiket' => 'Tiket Dilindungi']);
    }
}
