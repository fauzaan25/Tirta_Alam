<?php

namespace Tests\Feature;

use App\Models\PembelianTiket;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembelianTiketTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $owner;

    protected User $kasir;

    protected User $pengunjung;

    protected User $pengunjungLain;

    protected Tiket $tiketAktif;

    protected Tiket $tiketNonaktif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Test']);
        $this->owner = User::factory()->create(['role' => 'owner', 'nama' => 'Owner Test']);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'nama' => 'Kasir Test']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Budi Pengunjung']);
        $this->pengunjungLain = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Siti Pengunjung']);

        $this->tiketAktif = Tiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'harga' => 20000,
            'keterangan' => 'Sudah termasuk asuransi.',
            'aktif' => true,
        ]);

        $this->tiketNonaktif = Tiket::create([
            'nama_tiket' => 'Tiket Promo Berakhir',
            'harga' => 10000,
            'keterangan' => 'Tidak aktif.',
            'aktif' => false,
        ]);
    }

    public function test_pengunjung_can_buy_active_tiket_online_and_view_etiket_and_history(): void
    {
        $tanggal = now()->addDay()->toDateString();

        $response = $this->actingAs($this->pengunjung)->post('/beli-tiket', [
            'tiket_id' => $this->tiketAktif->id,
            'jumlah' => 3,
            'tanggal_kunjungan' => $tanggal,
        ]);

        $pembelian = PembelianTiket::first();
        $this->assertNotNull($pembelian);
        $this->assertMatchesRegularExpression('/^TA-\d{8}-\d{4}$/', $pembelian->kode_tiket);
        $this->assertEquals($this->pengunjung->id, $pembelian->user_id);
        $this->assertEquals('Budi Pengunjung', $pembelian->nama_pembeli);
        $this->assertEquals(3, $pembelian->jumlah);
        $this->assertEquals(60000, (int) $pembelian->total_harga);
        $this->assertEquals('online', $pembelian->sumber);
        $this->assertEquals('menunggu', $pembelian->status);

        $response->assertRedirect(route('pembelian-tiket.pengunjung.show', $pembelian));

        // Lihat halaman e-tiket
        $etiketPage = $this->actingAs($this->pengunjung)->get("/tiket-saya/{$pembelian->id}");
        $etiketPage->assertStatus(200);
        $etiketPage->assertSee($pembelian->kode_tiket);
        $etiketPage->assertSee('Rp60.000');

        // Lihat riwayat pembelian
        $historyPage = $this->actingAs($this->pengunjung)->get('/tiket-saya');
        $historyPage->assertStatus(200);
        $historyPage->assertSee($pembelian->kode_tiket);
    }

    public function test_pengunjung_cannot_view_another_pengunjungs_etiket(): void
    {
        $pembelianMilikBudi = PembelianTiket::create([
            'kode_tiket' => PembelianTiket::generateKodeTiket(),
            'user_id' => $this->pengunjung->id,
            'nama_pembeli' => $this->pengunjung->nama,
            'tiket_id' => $this->tiketAktif->id,
            'jumlah' => 2,
            'total_harga' => 40000,
            'tanggal_kunjungan' => now()->toDateString(),
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        $this->actingAs($this->pengunjungLain)
            ->get("/tiket-saya/{$pembelianMilikBudi->id}")
            ->assertStatus(403);
    }

    public function test_pembelian_validates_min_jumlah_date_not_yesterday_and_tiket_must_be_active(): void
    {
        $kemarin = now()->subDay()->toDateString();

        // Uji pada jalur pengunjung online
        $onlineInvalid = $this->actingAs($this->pengunjung)->post('/beli-tiket', [
            'tiket_id' => $this->tiketNonaktif->id,
            'jumlah' => 0,
            'tanggal_kunjungan' => $kemarin,
        ]);

        $onlineInvalid->assertSessionHasErrors(['tiket_id', 'jumlah', 'tanggal_kunjungan']);
        $this->assertDatabaseCount('pembelian_tiket', 0);

        // Uji pada jalur loket kasir
        $loketInvalid = $this->actingAs($this->kasir)->post('/pembelian-tiket/loket', [
            'nama_pembeli' => 'Tamu Walk-in',
            'tiket_id' => $this->tiketNonaktif->id,
            'jumlah' => 0,
            'tanggal_kunjungan' => $kemarin,
        ]);

        $loketInvalid->assertSessionHasErrors(['tiket_id', 'jumlah', 'tanggal_kunjungan']);
        $this->assertDatabaseCount('pembelian_tiket', 0);
    }

    public function test_kasir_can_create_loket_walkin_transaction_and_print_receipt(): void
    {
        $hariIni = now()->toDateString();

        $response = $this->actingAs($this->kasir)->post('/pembelian-tiket/loket', [
            'nama_pembeli' => 'Bapak Hendra (Walk-in)',
            'tiket_id' => $this->tiketAktif->id,
            'jumlah' => 4,
            'tanggal_kunjungan' => $hariIni,
        ]);

        $pembelian = PembelianTiket::first();
        $this->assertNotNull($pembelian);
        $this->assertNull($pembelian->user_id);
        $this->assertEquals('loket', $pembelian->sumber);
        $this->assertEquals('terverifikasi', $pembelian->status);
        $this->assertEquals(80000, (int) $pembelian->total_harga);
        $this->assertEquals($this->kasir->id, $pembelian->dibuat_oleh);

        $response->assertRedirect(route('pembelian-tiket.show', $pembelian));

        // Cetak struk sederhana
        $cetak = $this->actingAs($this->kasir)->get("/pembelian-tiket/{$pembelian->id}/cetak");
        $cetak->assertStatus(200);
        $cetak->assertSee($pembelian->kode_tiket);
        $cetak->assertSee('Bapak Hendra (Walk-in)');
        $cetak->assertSee('Rp80.000');
    }

    public function test_kasir_and_admin_can_filter_and_update_status_while_only_admin_can_delete(): void
    {
        $p1 = PembelianTiket::create([
            'kode_tiket' => 'TA-20261120-0001',
            'user_id' => $this->pengunjung->id,
            'nama_pembeli' => 'Budi Pengunjung',
            'tiket_id' => $this->tiketAktif->id,
            'jumlah' => 2,
            'total_harga' => 40000,
            'tanggal_kunjungan' => now()->toDateString(),
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        $p2 = PembelianTiket::create([
            'kode_tiket' => 'TA-20261120-0002',
            'user_id' => null,
            'nama_pembeli' => 'Pengunjung Loket',
            'tiket_id' => $this->tiketAktif->id,
            'jumlah' => 1,
            'total_harga' => 20000,
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
            'sumber' => 'loket',
            'status' => 'terverifikasi',
            'dibuat_oleh' => $this->kasir->id,
        ]);

        // Filter berdasarkan status menunggu
        $filtered = $this->actingAs($this->kasir)->get('/pembelian-tiket?status=menunggu');
        $filtered->assertStatus(200);
        $filtered->assertSee('TA-20261120-0001');
        $filtered->assertDontSee('TA-20261120-0002');

        // Kasir tidak dapat memverifikasi manual tanpa pembayaran (menunggu -> terverifikasi ditolak)
        $verify = $this->actingAs($this->kasir)->patch("/pembelian-tiket/{$p1->id}/status", [
            'status' => 'terverifikasi',
        ]);
        $verify->assertSessionHas('error');
        $this->assertEquals('menunggu', $p1->fresh()->status);

        // Kasir masih dapat membatalkan pesanan menunggu sesuai peta transisi
        $cancel = $this->actingAs($this->kasir)->patch("/pembelian-tiket/{$p1->id}/status", [
            'status' => 'dibatalkan',
        ]);
        $cancel->assertSessionHas('success');
        $this->assertEquals('dibatalkan', $p1->fresh()->status);

        // Kasir tidak boleh menghapus
        $this->actingAs($this->kasir)->delete("/pembelian-tiket/{$p1->id}")->assertStatus(403);
        $this->assertDatabaseHas('pembelian_tiket', ['id' => $p1->id]);

        // Admin boleh menghapus
        $delete = $this->actingAs($this->admin)->delete("/pembelian-tiket/{$p1->id}");
        $delete->assertRedirect(route('pembelian-tiket.index'));
        $this->assertDatabaseMissing('pembelian_tiket', ['id' => $p1->id]);
    }

    public function test_owner_is_strictly_read_only_on_pembelian_tiket(): void
    {
        $pembelian = PembelianTiket::create([
            'kode_tiket' => 'TA-20261120-0099',
            'user_id' => $this->pengunjung->id,
            'nama_pembeli' => 'Budi Pengunjung',
            'tiket_id' => $this->tiketAktif->id,
            'jumlah' => 2,
            'total_harga' => 40000,
            'tanggal_kunjungan' => now()->toDateString(),
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        $index = $this->actingAs($this->owner)->get('/pembelian-tiket');
        $index->assertStatus(200);
        $index->assertSee('TA-20261120-0099');
        $index->assertSee('Mode Lihat Saja (Read-Only)');
        $index->assertDontSee('Transaksi Loket (Walk-in)');

        // Semua aksi mutasi & cetak diblokir 403 untuk Owner
        $this->actingAs($this->owner)->get('/pembelian-tiket/loket')->assertStatus(403);
        $this->actingAs($this->owner)->post('/pembelian-tiket/loket', [
            'nama_pembeli' => 'Ilegal',
            'tiket_id' => $this->tiketAktif->id,
            'jumlah' => 1,
            'tanggal_kunjungan' => now()->toDateString(),
        ])->assertStatus(403);
        $this->actingAs($this->owner)->patch("/pembelian-tiket/{$pembelian->id}/status", [
            'status' => 'terverifikasi',
        ])->assertStatus(403);
        $this->actingAs($this->owner)->get("/pembelian-tiket/{$pembelian->id}/cetak")->assertStatus(403);
        $this->actingAs($this->owner)->delete("/pembelian-tiket/{$pembelian->id}")->assertStatus(403);
    }

    public function test_pengunjung_is_forbidden_from_dashboard_pembelian_tiket(): void
    {
        $this->actingAs($this->pengunjung)->get('/pembelian-tiket')->assertStatus(403);
        $this->actingAs($this->pengunjung)->get('/pembelian-tiket/loket')->assertStatus(403);
    }
}
