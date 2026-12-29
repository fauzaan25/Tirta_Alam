<?php

namespace Tests\Feature;

use App\Models\FasilitasSewa;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\PenyewaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenyewaanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $owner;

    protected User $kasir;

    protected User $pengunjung;

    protected User $pengunjungLain;

    protected FasilitasSewa $aula;

    protected FasilitasSewa $villa;

    protected FasilitasSewa $unitTutup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Test']);
        $this->owner = User::factory()->create(['role' => 'owner', 'nama' => 'Owner Test']);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'nama' => 'Kasir Test']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Budi Penyewa', 'no_telepon' => '081234567801']);
        $this->pengunjungLain = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Siti Penyewa', 'no_telepon' => '081234567802']);

        $this->aula = FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Utama Bale Tirta',
            'fasilitas' => 'Kapasitas 150 orang, sound system.',
            'harga' => 1500000,
            'status_ketersediaan' => 'tersedia',
        ]);

        $this->villa = FasilitasSewa::create([
            'jenis' => 'penginapan',
            'nama' => 'Villa Mata Air',
            'fasilitas' => '2 kamar tidur, AC, water heater.',
            'harga' => 750000,
            'status_ketersediaan' => 'tersedia',
        ]);

        $this->unitTutup = FasilitasSewa::create([
            'jenis' => 'penginapan',
            'nama' => 'Pondok Perawatan',
            'fasilitas' => 'Sedang direnovasi.',
            'harga' => 300000,
            'status_ketersediaan' => 'tidak_tersedia',
        ]);
    }

    public function test_penyewaan_service_detects_all_overlap_cases_accurately(): void
    {
        $service = app(PenyewaanService::class);

        $d1 = now()->addDays(5)->toDateString();
        $d2 = now()->addDays(6)->toDateString();
        $d3 = now()->addDays(7)->toDateString();
        $d4 = now()->addDays(8)->toDateString();
        $d5 = now()->addDays(9)->toDateString();

        // Buat penyewaan aktif pada aula: d2 s/d d4 (menunggu)
        Penyewaan::create([
            'kode_sewa' => 'SWA-TEST-0001',
            'user_id' => $this->pengunjung->id,
            'fasilitas_sewa_id' => $this->aula->id,
            'nama_penyewa' => 'Budi',
            'no_telepon' => '081234567801',
            'tanggal_mulai' => $d2,
            'tanggal_selesai' => $d4,
            'total_harga' => 4500000,
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        // Bentrok: sama persis, irisan awal, irisan akhir, berada di dalam rentang
        $this->assertTrue($service->isBentrok($this->aula->id, $d2, $d4));
        $this->assertTrue($service->isBentrok($this->aula->id, $d1, $d2));
        $this->assertTrue($service->isBentrok($this->aula->id, $d4, $d5));
        $this->assertTrue($service->isBentrok($this->aula->id, $d3, $d3));

        // Tidak bentrok: sebelum atau sesudah tanpa irisan
        $this->assertFalse($service->isBentrok($this->aula->id, $d1, $d1));
        $this->assertFalse($service->isBentrok($this->aula->id, $d5, $d5));

        // Tidak bentrok: fasilitas berbeda pada tanggal sama
        $this->assertFalse($service->isBentrok($this->villa->id, $d2, $d4));

        // Daftar tanggal terisi mencakup d2, d3, d4
        $this->assertEquals([$d2, $d3, $d4], $service->daftarTanggalTerisi($this->aula->id));

        // Jika status dibatalkan atau selesai, jadwal kembali tersedia (tidak bentrok)
        Penyewaan::where('kode_sewa', 'SWA-TEST-0001')->update(['status' => 'dibatalkan']);
        $this->assertFalse($service->isBentrok($this->aula->id, $d2, $d4));

        Penyewaan::where('kode_sewa', 'SWA-TEST-0001')->update(['status' => 'selesai']);
        $this->assertFalse($service->isBentrok($this->aula->id, $d2, $d4));

        // Jika status terkonfirmasi, bentrok kembali aktif
        Penyewaan::where('kode_sewa', 'SWA-TEST-0001')->update(['status' => 'terkonfirmasi']);
        $this->assertTrue($service->isBentrok($this->aula->id, $d2, $d4));
    }

    public function test_pengunjung_can_create_penyewaan_and_conflict_is_rejected_with_expected_message(): void
    {
        $mulai = now()->addDays(2)->toDateString();
        $selesai = now()->addDays(4)->toDateString(); // 3 hari inklusif

        $response = $this->actingAs($this->pengunjung)->post("/sewa/{$this->aula->id}", [
            'nama_penyewa' => 'Budi Santoso',
            'no_telepon' => '081234567801',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
        ]);

        $penyewaan = Penyewaan::first();
        $this->assertNotNull($penyewaan);
        $this->assertMatchesRegularExpression('/^SWA-\d{8}-\d{4}$/', $penyewaan->kode_sewa);
        $this->assertEquals(3, $penyewaan->jumlah_hari);
        $this->assertEquals(4500000, (int) $penyewaan->total_harga); // 3 x 1.500.000
        $this->assertEquals('online', $penyewaan->sumber);
        $this->assertEquals('menunggu', $penyewaan->status);
        $response->assertRedirect(route('penyewaan.pengunjung.show', $penyewaan));

        // Pengunjung lain mencoba menyewa tanggal yang bentrok pada aula yang sama -> DITOLAK
        $conflictResponse = $this->actingAs($this->pengunjungLain)->post("/sewa/{$this->aula->id}", [
            'nama_penyewa' => 'Siti Rahmawati',
            'no_telepon' => '081234567802',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(5)->toDateString(),
        ]);

        $conflictResponse->assertSessionHasErrors('tanggal_mulai');
        $this->assertStringContainsString(
            'tidak tersedia pada tanggal tersebut, pilih tanggal lain',
            strtolower((string) session('error'))
        );
        $this->assertDatabaseCount('penyewaan', 1);

        // Pengunjung lain tidak boleh melihat detail sewa milik Budi
        $this->actingAs($this->pengunjungLain)
            ->get("/sewa-saya/{$penyewaan->id}")
            ->assertStatus(403);

        // Kalender ketersediaan pada halaman detail publik menampilkan jadwal terisi
        $publicDetail = $this->get("/aula-penginapan/{$this->aula->id}");
        $publicDetail->assertStatus(200);
        $publicDetail->assertSee('Kalender Ketersediaan');
        $publicDetail->assertSee($mulai);
    }

    public function test_kasir_can_create_loket_penyewaan_and_update_status_while_only_admin_can_delete(): void
    {
        $mulai = now()->addDays(1)->toDateString();
        $selesai = now()->addDays(2)->toDateString(); // 2 hari

        $response = $this->actingAs($this->kasir)->post('/penyewaan/loket', [
            'fasilitas_sewa_id' => $this->villa->id,
            'nama_penyewa' => 'Tamu Langsung',
            'no_telepon' => '081299998888',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
        ]);

        $penyewaan = Penyewaan::first();
        $this->assertNotNull($penyewaan);
        $this->assertNull($penyewaan->user_id);
        $this->assertEquals('loket', $penyewaan->sumber);
        $this->assertEquals('terkonfirmasi', $penyewaan->status);
        $this->assertEquals(1500000, (int) $penyewaan->total_harga); // 2 x 750.000
        $response->assertRedirect(route('penyewaan.show', $penyewaan));

        // Input loket bentrok pada tanggal yang sama juga ditolak
        $bentrokLoket = $this->actingAs($this->kasir)->post('/penyewaan/loket', [
            'fasilitas_sewa_id' => $this->villa->id,
            'nama_penyewa' => 'Tamu Kedua',
            'no_telepon' => '081277776666',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
        ]);
        $bentrokLoket->assertSessionHasErrors('tanggal_mulai');
        $this->assertDatabaseCount('penyewaan', 1);

        // Kasir ubah status ke selesai
        $this->actingAs($this->kasir)->patch("/penyewaan/{$penyewaan->id}/status", [
            'status' => 'selesai',
        ])->assertSessionHas('success');
        $this->assertEquals('selesai', $penyewaan->fresh()->status);

        // Kasir tidak boleh menghapus
        $this->actingAs($this->kasir)->delete("/penyewaan/{$penyewaan->id}")->assertStatus(403);
        $this->assertDatabaseHas('penyewaan', ['id' => $penyewaan->id]);

        // Admin boleh menghapus
        $this->actingAs($this->admin)->delete("/penyewaan/{$penyewaan->id}")->assertRedirect(route('penyewaan.index'));
        $this->assertDatabaseMissing('penyewaan', ['id' => $penyewaan->id]);
    }

    public function test_owner_is_strictly_read_only_on_penyewaan(): void
    {
        $penyewaan = Penyewaan::create([
            'kode_sewa' => 'SWA-20261120-0050',
            'user_id' => $this->pengunjung->id,
            'fasilitas_sewa_id' => $this->aula->id,
            'nama_penyewa' => 'Budi',
            'no_telepon' => '081234567801',
            'tanggal_mulai' => now()->addDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'total_harga' => 1500000,
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        $index = $this->actingAs($this->owner)->get('/penyewaan');
        $index->assertStatus(200);
        $index->assertSee('SWA-20261120-0050');
        $index->assertSee('Mode Lihat Saja (Read-Only)');
        $index->assertDontSee('Input Penyewaan Loket');

        $this->actingAs($this->owner)->get("/penyewaan/{$penyewaan->id}")->assertStatus(200);
        $this->actingAs($this->owner)->get('/penyewaan/loket')->assertStatus(403);
        $this->actingAs($this->owner)->post('/penyewaan/loket', [
            'fasilitas_sewa_id' => $this->aula->id,
            'nama_penyewa' => 'Ilegal',
            'no_telepon' => '081234567890',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(10)->toDateString(),
        ])->assertStatus(403);
        $this->actingAs($this->owner)->patch("/penyewaan/{$penyewaan->id}/status", [
            'status' => 'terkonfirmasi',
        ])->assertStatus(403);
        $this->actingAs($this->owner)->delete("/penyewaan/{$penyewaan->id}")->assertStatus(403);
    }

    public function test_pengunjung_is_forbidden_from_dashboard_penyewaan(): void
    {
        $this->actingAs($this->pengunjung)->get('/penyewaan')->assertStatus(403);
        $this->actingAs($this->pengunjung)->get('/penyewaan/loket')->assertStatus(403);
    }
}
