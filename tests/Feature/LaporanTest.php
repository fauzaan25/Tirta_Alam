<?php

namespace Tests\Feature;

use App\Models\FasilitasSewa;
use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $owner;

    protected User $kasir;

    protected User $pengunjung;

    protected Tiket $tiketReguler;

    protected Tiket $tiketRombongan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Test']);
        $this->owner = User::factory()->create(['role' => 'owner', 'nama' => 'Owner Test']);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'nama' => 'Kasir Test']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Budi Test']);

        $this->tiketReguler = Tiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'harga' => 20000,
            'aktif' => true,
        ]);

        $this->tiketRombongan = Tiket::create([
            'nama_tiket' => 'Tiket Rombongan',
            'harga' => 18000,
            'aktif' => true,
        ]);

        $aula = FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Utama Bale Tirta',
            'fasilitas' => 'Sound system.',
            'harga' => 1500000,
            'status_ketersediaan' => 'tersedia',
        ]);

        // 1 pembelian tiket terverifikasi: 5 orang x Rp20.000 = Rp100.000
        $tiketOrder = PembelianTiket::create([
            'kode_tiket' => 'TA-20261120-0001',
            'user_id' => $this->pengunjung->id,
            'nama_pembeli' => 'Budi Test',
            'tiket_id' => $this->tiketReguler->id,
            'jumlah' => 5,
            'total_harga' => 100000,
            'tanggal_kunjungan' => now()->toDateString(),
            'sumber' => 'online',
            'status' => 'terverifikasi',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        // 1 pembelian tiket loket selesai: 2 orang x Rp18.000 = Rp36.000
        PembelianTiket::create([
            'kode_tiket' => 'TA-20261120-0002',
            'user_id' => null,
            'nama_pembeli' => 'Rombongan Sekolah',
            'tiket_id' => $this->tiketRombongan->id,
            'jumlah' => 2,
            'total_harga' => 36000,
            'tanggal_kunjungan' => now()->toDateString(),
            'sumber' => 'loket',
            'status' => 'selesai',
            'dibuat_oleh' => $this->kasir->id,
        ]);

        // 1 penyewaan terkonfirmasi: Rp1.500.000
        $sewaOrder = Penyewaan::create([
            'kode_sewa' => 'SWA-20261120-0001',
            'user_id' => $this->pengunjung->id,
            'fasilitas_sewa_id' => $aula->id,
            'nama_penyewa' => 'Budi Test',
            'no_telepon' => '081234567890',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'total_harga' => 1500000,
            'sumber' => 'online',
            'status' => 'terkonfirmasi',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        // 1 pembayaran diverifikasi
        Pembayaran::create([
            'payable_type' => PembelianTiket::class,
            'payable_id' => $tiketOrder->id,
            'metode' => 'transfer_bank',
            'jumlah' => 100000,
            'tanggal_bayar' => now(),
            'bukti_pembayaran' => null,
            'status' => 'diverifikasi',
            'diverifikasi_oleh' => $this->kasir->id,
        ]);

        Pembayaran::create([
            'payable_type' => Penyewaan::class,
            'payable_id' => $sewaOrder->id,
            'metode' => 'tunai',
            'jumlah' => 1500000,
            'tanggal_bayar' => now(),
            'bukti_pembayaran' => null,
            'status' => 'diverifikasi',
            'diverifikasi_oleh' => $this->kasir->id,
        ]);
    }

    public function test_admin_and_kasir_can_view_all_four_report_types_with_summary_and_export_buttons(): void
    {
        foreach ([$this->admin, $this->kasir] as $user) {
            // 1. Pembelian Tiket + ringkasan (100.000 + 36.000 + 1.500.000 = 1.636.000; 7 tiket; 1 penyewaan)
            $tiket = $this->actingAs($user)->get('/laporan?jenis=pembelian_tiket');
            $tiket->assertStatus(200);
            $tiket->assertSee('Rp1.636.000');
            $tiket->assertSee('TA-20261120-0001');
            $tiket->assertSee('Ekspor PDF');
            $tiket->assertSee('Ekspor Excel');
            $tiket->assertSee('Cetak');

            // 2. Pengunjung per tanggal (total 7 orang hari ini)
            $pengunjung = $this->actingAs($user)->get('/laporan?jenis=pengunjung');
            $pengunjung->assertStatus(200);
            $pengunjung->assertSee('7 orang');

            // 3. Penyewaan
            $penyewaan = $this->actingAs($user)->get('/laporan?jenis=penyewaan');
            $penyewaan->assertStatus(200);
            $penyewaan->assertSee('SWA-20261120-0001');

            // 4. Pembayaran
            $pembayaran = $this->actingAs($user)->get('/laporan?jenis=pembayaran');
            $pembayaran->assertStatus(200);
            $pembayaran->assertSee('Transfer Bank');
        }
    }

    public function test_report_shows_data_tidak_tersedia_when_filter_matches_nothing(): void
    {
        $response = $this->actingAs($this->admin)->get('/laporan?jenis=pembelian_tiket&tanggal_mulai=2099-01-01&tanggal_selesai=2099-01-31');

        $response->assertStatus(200);
        $response->assertSee('Data tidak tersedia');
    }

    public function test_admin_and_kasir_can_print_and_export_pdf_and_excel(): void
    {
        foreach ([$this->admin, $this->kasir] as $user) {
            // Pratinjau cetak
            $cetak = $this->actingAs($user)->get('/laporan/cetak?jenis=pembelian_tiket');
            $cetak->assertStatus(200);
            $cetak->assertSee('TAMAN WISATA TIRTA ALAM');
            $cetak->assertSee('TA-20261120-0001');

            // Ekspor PDF (DomPDF nyata)
            $pdf = $this->actingAs($user)->get('/laporan/pdf?jenis=pembelian_tiket');
            $pdf->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));

            // Ekspor Excel (Maatwebsite Excel v4 nyata)
            $excel = $this->actingAs($user)->get('/laporan/excel?jenis=pengunjung');
            $excel->assertStatus(200);
            $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('content-disposition'));
        }
    }

    public function test_owner_can_view_report_without_print_or_export_and_export_routes_return_403(): void
    {
        $index = $this->actingAs($this->owner)->get('/laporan?jenis=pembelian_tiket');
        $index->assertStatus(200);
        $index->assertSee('TA-20261120-0001');
        $index->assertSee('Mode Pantau Owner');
        $index->assertDontSee('Ekspor PDF');
        $index->assertDontSee('Ekspor Excel');

        // Semua rute cetak & ekspor wajib diblokir 403 di server
        $this->actingAs($this->owner)->get('/laporan/cetak')->assertStatus(403);
        $this->actingAs($this->owner)->get('/laporan/pdf')->assertStatus(403);
        $this->actingAs($this->owner)->get('/laporan/excel')->assertStatus(403);
    }

    public function test_pengunjung_is_forbidden_from_all_report_routes(): void
    {
        $this->actingAs($this->pengunjung)->get('/laporan')->assertStatus(403);
        $this->actingAs($this->pengunjung)->get('/laporan/cetak')->assertStatus(403);
        $this->actingAs($this->pengunjung)->get('/laporan/pdf')->assertStatus(403);
        $this->actingAs($this->pengunjung)->get('/laporan/excel')->assertStatus(403);
    }

    public function test_dashboard_renders_chartjs_monthly_graphs_for_admin_owner_and_kasir(): void
    {
        foreach ([$this->admin, $this->owner, $this->kasir] as $user) {
            $response = $this->actingAs($user)->get('/dashboard');
            $response->assertStatus(200);
            $response->assertSee('chartPengunjung');
            $response->assertSee('chartPendapatan');
            $response->assertSee('Grafik Pengunjung per Bulan');
            $response->assertSee('Grafik Pendapatan per Bulan');
        }
    }
}
