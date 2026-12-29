<?php

namespace Tests\Feature;

use App\Models\FasilitasSewa;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FasilitasSewaTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $owner;

    protected User $kasir;

    protected User $pengunjung;

    protected FasilitasSewa $aula;

    protected FasilitasSewa $penginapanMurah;

    protected FasilitasSewa $penginapanMahal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Test']);
        $this->owner = User::factory()->create(['role' => 'owner', 'nama' => 'Owner Test']);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'nama' => 'Kasir Test']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Pengunjung Test']);

        $this->aula = FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Utama Bale Tirta',
            'fasilitas' => 'Kapasitas 150 orang, sound system, kursi lipat.',
            'harga' => 1500000,
            'status_ketersediaan' => 'tersedia',
        ]);

        $this->penginapanMurah = FasilitasSewa::create([
            'jenis' => 'penginapan',
            'nama' => 'Pondok Tirta 1',
            'fasilitas' => '1 Queen Bed, AC, kamar mandi dalam.',
            'harga' => 350000,
            'status_ketersediaan' => 'tersedia',
        ]);

        $this->penginapanMahal = FasilitasSewa::create([
            'jenis' => 'penginapan',
            'nama' => 'Villa Mata Air',
            'fasilitas' => '2 kamar tidur, AC, TV LED, water heater.',
            'harga' => 750000,
            'status_ketersediaan' => 'tidak_tersedia',
        ]);
    }

    public function test_admin_can_view_list_and_detail_of_fasilitas_sewa(): void
    {
        $indexResponse = $this->actingAs($this->admin)->get('/fasilitas-sewa');
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Aula Utama Bale Tirta');
        $indexResponse->assertSee('Tambah Aula / Penginapan');

        $showResponse = $this->actingAs($this->admin)->get("/fasilitas-sewa/{$this->aula->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Aula Utama Bale Tirta');
        $showResponse->assertSee('Kapasitas 150 orang');
        $showResponse->assertSee('Ubah Data');
    }

    public function test_owner_and_kasir_can_view_list_and_detail_in_read_only_mode(): void
    {
        foreach ([$this->owner, $this->kasir] as $user) {
            $index = $this->actingAs($user)->get('/fasilitas-sewa');
            $index->assertStatus(200);
            $index->assertSee('Aula Utama Bale Tirta');
            $index->assertSee('Mode Lihat Saja (Read-Only)');
            $index->assertDontSee('Tambah Aula / Penginapan');

            $show = $this->actingAs($user)->get("/fasilitas-sewa/{$this->aula->id}");
            $show->assertStatus(200);
            $show->assertSee('Aula Utama Bale Tirta');
            $show->assertDontSee('Ubah Data');
        }
    }

    public function test_pengunjung_is_forbidden_from_dashboard_fasilitas_sewa(): void
    {
        $this->actingAs($this->pengunjung)->get('/fasilitas-sewa')->assertStatus(403);
        $this->actingAs($this->pengunjung)->get("/fasilitas-sewa/{$this->aula->id}")->assertStatus(403);
    }

    public function test_admin_can_create_update_and_delete_unused_fasilitas_sewa(): void
    {
        $create = $this->actingAs($this->admin)->post('/fasilitas-sewa', [
            'jenis' => 'penginapan',
            'nama' => 'Pondok Tirta 3',
            'fasilitas' => 'AC, TV, Kamar mandi air hangat.',
            'harga' => 400000,
            'status_ketersediaan' => 'tersedia',
        ]);

        $create->assertRedirect(route('fasilitas-sewa.index'));

        $created = FasilitasSewa::where('nama', 'Pondok Tirta 3')->first();
        $this->assertNotNull($created);

        $update = $this->actingAs($this->admin)->put("/fasilitas-sewa/{$created->id}", [
            'jenis' => 'penginapan',
            'nama' => 'Pondok Tirta 3 VIP',
            'fasilitas' => 'AC, Smart TV, sarapan.',
            'harga' => 500000,
            'status_ketersediaan' => 'tidak_tersedia',
        ]);

        $update->assertRedirect(route('fasilitas-sewa.index'));
        $created->refresh();
        $this->assertEquals('Pondok Tirta 3 VIP', $created->nama);
        $this->assertEquals('tidak_tersedia', $created->status_ketersediaan);

        $delete = $this->actingAs($this->admin)->delete("/fasilitas-sewa/{$created->id}");
        $delete->assertRedirect(route('fasilitas-sewa.index'));
        $this->assertDatabaseMissing('fasilitas_sewa', ['id' => $created->id]);
    }

    public function test_deleting_fasilitas_sewa_with_existing_penyewaan_is_rejected(): void
    {
        Penyewaan::create([
            'kode_sewa' => 'SWA-TEST-0001',
            'user_id' => $this->pengunjung->id,
            'fasilitas_sewa_id' => $this->aula->id,
            'nama_penyewa' => $this->pengunjung->nama,
            'no_telepon' => '081234567890',
            'tanggal_mulai' => now()->addDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'total_harga' => 3000000,
            'sumber' => 'online',
            'status' => 'terkonfirmasi',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        $response = $this->actingAs($this->admin)->delete("/fasilitas-sewa/{$this->aula->id}");

        $response->assertRedirect(route('fasilitas-sewa.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('fasilitas_sewa', ['id' => $this->aula->id]);
    }

    public function test_non_admin_roles_cannot_mutate_fasilitas_sewa(): void
    {
        foreach ([$this->owner, $this->kasir, $this->pengunjung] as $user) {
            $this->actingAs($user)->get('/fasilitas-sewa/create')->assertStatus(403);
            $this->actingAs($user)->post('/fasilitas-sewa', [
                'jenis' => 'aula',
                'nama' => 'Ilegal',
                'fasilitas' => 'Tidak sah',
                'harga' => 100000,
                'status_ketersediaan' => 'tersedia',
            ])->assertStatus(403);
            $this->actingAs($user)->get("/fasilitas-sewa/{$this->aula->id}/edit")->assertStatus(403);
            $this->actingAs($user)->put("/fasilitas-sewa/{$this->aula->id}", [
                'jenis' => 'aula',
                'nama' => 'Diubah Ilegal',
                'fasilitas' => 'Tidak sah',
                'harga' => 100000,
                'status_ketersediaan' => 'tersedia',
            ])->assertStatus(403);
            $this->actingAs($user)->delete("/fasilitas-sewa/{$this->aula->id}")->assertStatus(403);
        }

        $this->assertDatabaseHas('fasilitas_sewa', ['id' => $this->aula->id, 'nama' => 'Aula Utama Bale Tirta']);
    }

    public function test_public_sewa_list_supports_jenis_and_harga_filters_and_shows_sewa_button(): void
    {
        // Tanpa filter (guest)
        $all = $this->get('/aula-penginapan');
        $all->assertStatus(200);
        $all->assertSee('Aula Utama Bale Tirta');
        $all->assertSee('Pondok Tirta 1');
        $all->assertSee('Villa Mata Air');
        $all->assertSee('Sewa');

        // Filter jenis = aula
        $onlyAula = $this->get('/aula-penginapan?jenis=aula');
        $onlyAula->assertStatus(200);
        $onlyAula->assertSee('Aula Utama Bale Tirta');
        $onlyAula->assertDontSee('Pondok Tirta 1');

        // Filter jenis = penginapan + rentang harga 300.000 - 500.000
        $filteredPrice = $this->get('/aula-penginapan?jenis=penginapan&harga_min=300000&harga_max=500000');
        $filteredPrice->assertStatus(200);
        $filteredPrice->assertSee('Pondok Tirta 1');
        $filteredPrice->assertDontSee('Villa Mata Air');
        $filteredPrice->assertDontSee('Aula Utama Bale Tirta');
    }

    public function test_public_and_pengunjung_can_view_sewa_detail_page(): void
    {
        // Tamu tanpa login
        $guestDetail = $this->get("/aula-penginapan/{$this->aula->id}");
        $guestDetail->assertStatus(200);
        $guestDetail->assertSee('Aula Utama Bale Tirta');
        $guestDetail->assertSee('Rp1.500.000');
        $guestDetail->assertSee('Sewa');

        // Pengunjung yang login
        $pengunjungDetail = $this->actingAs($this->pengunjung)->get("/aula-penginapan/{$this->penginapanMurah->id}");
        $pengunjungDetail->assertStatus(200);
        $pengunjungDetail->assertSee('Pondok Tirta 1');
        $pengunjungDetail->assertSee('Rp350.000');
    }
}
