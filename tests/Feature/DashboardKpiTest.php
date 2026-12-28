<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\FasilitasSewa;
use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\ProfilWisata;
use App\Models\Tiket;
use App\Models\User;
use App\Services\LaporanService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

class DashboardKpiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
    }

    private function buatTiketMaster(string $nama, float $harga, bool $aktif = true): Tiket
    {
        return Tiket::create([
            'nama_tiket' => $nama,
            'harga' => $harga,
            'keterangan' => 'Keterangan ' . $nama,
            'aktif' => $aktif,
        ]);
    }

    private function buatPenjualanTiket(Tiket $tiket, string $status, int $jumlah, string $tanggal, string $sumber = 'online'): PembelianTiket
    {
        return PembelianTiket::create([
            'kode_tiket' => PembelianTiket::generateKodeTiket(),
            'user_id' => null,
            'nama_pembeli' => 'Pembeli ' . $status,
            'tiket_id' => $tiket->id,
            'jumlah' => $jumlah,
            'total_harga' => $jumlah * (float) $tiket->harga,
            'tanggal_kunjungan' => $tanggal,
            'sumber' => $sumber,
            'status' => $status,
            'dibuat_oleh' => $this->kasir->id,
        ]);
    }

    private function buatSewaMaster(string $jenis, string $nama, float $harga): FasilitasSewa
    {
        return FasilitasSewa::create([
            'jenis' => $jenis,
            'nama' => $nama,
            'fasilitas' => 'Fasilitas lengkap',
            'harga' => $harga,
            'status_ketersediaan' => 'tersedia',
        ]);
    }

    private function buatSewaTransaksi(FasilitasSewa $fasilitas, string $status, float $total, string $tanggalMulai): Penyewaan
    {
        return Penyewaan::create([
            'kode_sewa' => Penyewaan::generateKodeSewa(),
            'user_id' => null,
            'fasilitas_sewa_id' => $fasilitas->id,
            'nama_penyewa' => 'Penyewa ' . $status,
            'no_telepon' => '081234567890',
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalMulai,
            'total_harga' => $total,
            'sumber' => 'online',
            'status' => $status,
            'dibuat_oleh' => $this->kasir->id,
        ]);
    }

    public function test_owner_dashboard_kpis_equal_laporan_revenue_and_visitors_for_all_status_mix(): void
    {
        $tahun = (int) now()->year;
        $tgl1 = "{$tahun}-03-10";
        $tgl2 = "{$tahun}-07-15";

        $tiket = $this->buatTiketMaster('Tiket Masuk', 35000);
        $aula = $this->buatSewaMaster('aula', 'Aula Serbaguna', 500000);
        $villa = $this->buatSewaMaster('penginapan', 'Penginapan Melati', 250000);

        // Tiket: hanya terverifikasi & selesai yang dihitung (2 + 3 = 5 pengunjung; 70.000 + 105.000 = 175.000)
        $this->buatPenjualanTiket($tiket, 'terverifikasi', 2, $tgl1);
        $this->buatPenjualanTiket($tiket, 'selesai', 3, $tgl2, 'loket');
        $this->buatPenjualanTiket($tiket, 'menunggu', 10, $tgl1);
        $this->buatPenjualanTiket($tiket, 'dibatalkan', 7, $tgl2);

        // Sewa: hanya terkonfirmasi & selesai yang dihitung (500.000 + 250.000 = 750.000)
        $this->buatSewaTransaksi($aula, 'terkonfirmasi', 500000, $tgl1);
        $this->buatSewaTransaksi($villa, 'selesai', 250000, $tgl2);
        $this->buatSewaTransaksi($aula, 'menunggu', 999000, $tgl1);
        $this->buatSewaTransaksi($villa, 'dibatalkan', 888000, $tgl2);

        $service = app(LaporanService::class);
        $ringkasan = $service->getRingkasan([]);
        $ringkasanLaporanHttp = $this->actingAs($this->owner)
            ->get(route('laporan.index'))
            ->assertOk()
            ->viewData('ringkasan');

        $this->assertEquals(925000.0, $ringkasan['total_pendapatan_terverifikasi']);
        $this->assertEquals(175000.0, $ringkasan['pendapatan_tiket']);
        $this->assertEquals(750000.0, $ringkasan['pendapatan_sewa']);
        $this->assertSame(5, $ringkasan['total_tiket_terjual']);
        $this->assertSame(2, $ringkasan['jumlah_penyewaan']);
        $this->assertEquals($ringkasan, $ringkasanLaporanHttp);

        // KPI service dan halaman dashboard owner harus identik dengan laporan
        $kpiOwner = $service->getKpiDashboard($this->owner);
        $response = $this->actingAs($this->owner)->get(route('dashboard'))->assertOk();
        $kpiView = $response->viewData('kpi');
        $statistikBulanan = $response->viewData('statistikBulanan');

        $this->assertEquals($kpiOwner, $kpiView);
        $this->assertEquals($ringkasan['total_pendapatan_terverifikasi'], $kpiView['total_pendapatan']);
        $this->assertEquals($ringkasan['total_tiket_terjual'], $kpiView['total_pengunjung']);
        $this->assertEquals($ringkasan, $kpiView['ringkasan']);

        // Teks tampilan format Rupiah dan jumlah pengunjung muncul di halaman owner
        $response->assertSee('Rp925.000', false)
            ->assertSee('5 Orang', false)
            ->assertDontSee('Rp2.574.000', false);

        // Grafik bulanan memakai sumber status pendapatan yang sama
        $this->assertSame($tahun, $statistikBulanan['tahun']);
        $this->assertCount(12, $statistikBulanan['labels']);
        $this->assertSame(2, $statistikBulanan['pengunjung'][2]); // Maret (indeks 2): 2 tiket terverifikasi
        $this->assertSame(3, $statistikBulanan['pengunjung'][6]); // Juli (indeks 6): 3 tiket selesai
        $this->assertEquals(570000.0, $statistikBulanan['pendapatan'][2]); // 70.000 + 500.000
        $this->assertEquals(355000.0, $statistikBulanan['pendapatan'][6]); // 105.000 + 250.000

        // Label & canvas Chart.js yang dipertahankan
        $response->assertSee('Grafik Pengunjung per Bulan')
            ->assertSee('Grafik Pendapatan per Bulan')
            ->assertSee('chartPengunjung')
            ->assertSee('chartPendapatan');

        // Semua query dashboard berada di LaporanService, bukan di Blade
        $bladeSource = file_get_contents(resource_path('views/dashboard.blade.php'));
        $this->assertIsString($bladeSource);
        $this->assertStringNotContainsString('App\\Models', $bladeSource);
        $this->assertStringNotContainsString('DB::', $bladeSource);
        $this->assertStringNotContainsString('::where', $bladeSource);
    }

    public function test_admin_and_kasir_dashboard_labels_are_dynamic_not_hardcoded(): void
    {
        // Harga tiket non-default: 35.000 (termurah aktif berbayar) & 50.000
        $this->buatTiketMaster('Tiket Anak', 35000);
        $this->buatTiketMaster('Tiket Dewasa', 50000);
        $this->buatTiketMaster('Tiket Nonaktif Murah', 10000, false);

        // Jumlah fasilitas non-default: 1 aula, 4 penginapan
        $this->buatSewaMaster('aula', 'Aula Kecil', 300000);
        for ($i = 1; $i <= 4; $i++) {
            $this->buatSewaMaster('penginapan', "Kamar Penginapan {$i}", 150000 + $i);
        }

        // Profil wisata non-default: 6 fasilitas & 2 wahana
        for ($i = 1; $i <= 6; $i++) {
            ProfilWisata::create(['judul' => "Fasilitas {$i}", 'isi' => 'Isi', 'kategori' => 'fasilitas', 'urutan' => $i]);
        }
        for ($i = 1; $i <= 2; $i++) {
            ProfilWisata::create(['judul' => "Wahana {$i}", 'isi' => 'Isi', 'kategori' => 'wahana', 'urutan' => $i]);
        }

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp35.000 / orang (mulai dari)', false)
            ->assertSee('1 Aula &amp; 4 Penginapan', false)
            ->assertSee('6 Fasilitas &amp; 2 Wahana', false)
            ->assertDontSee('Rp20.000 / orang (aktif)', false)
            ->assertDontSee('2 Aula &amp; 3 Penginapan', false)
            ->assertDontSee('2 Aula & 3 Penginapan', false)
            ->assertDontSee('4 Kolam + 8 Wahana Utama', false);

        // Kasir: harga tiket reguler dari harga tiket terendah (35.000, bukan Rp20.000 hardcoded)
        $this->actingAs($this->kasir)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp35.000', false)
            ->assertDontSee('>Rp20.000<', false);
    }

    public function test_search_filters_escape_like_wildcards_percent_underscore_and_backslash(): void
    {
        $this->buatTiketMaster('Tiket 100% Asli', 20000);
        $this->buatTiketMaster('Tiket 100 Persen', 25000);
        $this->buatTiketMaster('Tiket_x_khusus', 30000);
        $this->buatTiketMaster('Tiket X khusus lain', 35000);
        $this->buatTiketMaster('Tiket jalur\\lama', 40000);

        // Pencarian literal '%' hanya menemukan tiket yang benar-benar mengandung '%'
        $hasilPersen = $this->actingAs($this->admin)->get(route('tikets.index', ['search' => '%']))
            ->assertOk()->viewData('tikets')->items();
        $this->assertCount(1, $hasilPersen);
        $this->assertSame('Tiket 100% Asli', $hasilPersen[0]->nama_tiket);

        // Pencarian '100% Asli' literal tidak menganggap '%' sebagai wildcard
        $hasilPersenPenuh = $this->actingAs($this->admin)->get(route('tikets.index', ['search' => '100%']))
            ->assertOk()->viewData('tikets')->items();
        $this->assertCount(1, $hasilPersenPenuh);

        // Pencarian '_' literal hanya menemukan nama dengan garis bawah
        $hasilGarisBawah = $this->actingAs($this->admin)->get(route('tikets.index', ['search' => 'Tiket_x']))
            ->assertOk()->viewData('tikets')->items();
        $this->assertCount(1, $hasilGarisBawah);
        $this->assertSame('Tiket_x_khusus', $hasilGarisBawah[0]->nama_tiket);

        // Pencarian '_' saja tidak mengembalikan semua tiket
        $hasilUnderscoreSaja = $this->actingAs($this->admin)->get(route('tikets.index', ['search' => '_']))
            ->assertOk()->viewData('tikets')->items();
        $this->assertCount(1, $hasilUnderscoreSaja);

        // Backslash literal
        $hasilBackslash = $this->actingAs($this->admin)->get(route('tikets.index', ['search' => '\\']))
            ->assertOk()->viewData('tikets')->items();
        $this->assertCount(1, $hasilBackslash);
        $this->assertSame('Tiket jalur\\lama', $hasilBackslash[0]->nama_tiket);

        // Pencarian pada FasilitasSewa dan User juga escape wildcard
        $this->buatSewaMaster('aula', 'Aula 50% Kapasitas', 100000);
        $this->buatSewaMaster('aula', 'Aula 50 Orang', 120000);
        $hasilFasilitas = $this->actingAs($this->admin)->get(route('fasilitas-sewa.index', ['search' => '50%']))
            ->assertOk()->viewData('fasilitasList')->items();
        $this->assertCount(1, $hasilFasilitas);

        User::factory()->create(['role' => 'pengunjung', 'nama' => 'Budi_Santoso']);
        User::factory()->create(['role' => 'pengunjung', 'nama' => 'BudiXSantoso']);
        $hasilUser = $this->actingAs($this->admin)->get(route('users.index', ['search' => 'Budi_Santoso']))
            ->assertOk()->viewData('users')->items();
        $this->assertCount(1, $hasilUser);
        $this->assertSame('Budi_Santoso', $hasilUser[0]->nama);
    }

    public function test_security_and_payment_config_defaults_are_safe(): void
    {
        $this->assertSame('id', config('app.locale'));
        $this->assertFalse(config('filesystems.disks.local.serve'));

        $pembayaran = config('pembayaran');
        $this->assertIsArray($pembayaran);
        $this->assertArrayHasKey('rekening', $pembayaran);
        $this->assertArrayHasKey('qris', $pembayaran);
        $this->assertSame('Bank BRI', $pembayaran['rekening'][0]['bank']);

        $this->assertInstanceOf(MustVerifyEmail::class, new User);

        // Password::defaults() mengharuskan minimal 8 karakter, huruf besar-kecil, dan angka
        $defaultRule = Password::defaults();
        $this->assertNotNull($defaultRule);

        $validatorLemah = validator(['password' => 'rahasia'], ['password' => ['required', Password::defaults()]]);
        $this->assertTrue($validatorLemah->fails());

        $validatorTanpaAngka = validator(['password' => 'rahasiaPanjang'], ['password' => ['required', Password::defaults()]]);
        $this->assertTrue($validatorTanpaAngka->fails());

        $validatorKuat = validator(['password' => 'Rahasia123'], ['password' => ['required', Password::defaults()]]);
        $this->assertFalse($validatorKuat->fails());

        $this->assertNotEmpty(config('pembayaran.qris'));
        $this->assertTrue(class_exists(\App\Exports\LaporanExport::class));
        $this->assertSame(['admin', 'owner', 'kasir', 'pengunjung'], Role::values());
    }

    public function test_database_seeder_only_creates_demo_users_in_local_and_testing(): void
    {
        $demoEmails = [
            'admin@tirtaalam.com',
            'owner@tirtaalam.com',
            'kasir@tirtaalam.com',
            'budi@gmail.com',
            'siti@gmail.com',
        ];

        // Bersihkan 3 user yang dibuat di setUp agar hitungan seeder terisolasi
        User::query()->delete();
        $this->assertSame(0, User::count());

        // Environment production -> akun demo tidak dibuat, master data tetap diisi
        $app = $this->app;
        $envAwal = $app['env'];
        try {
            $app['env'] = 'production';
            (new DatabaseSeeder())->run();
        } finally {
            $app['env'] = $envAwal;
        }

        $this->assertSame(0, User::whereIn('email', $demoEmails)->count());
        $this->assertSame(0, User::count());
        $this->assertGreaterThan(0, Tiket::count(), 'Master data tiket tetap di-seed di production.');

        // Environment testing -> akun demo dibuat dengan password default (local/testing only)
        $app['env'] = 'testing';
        (new DatabaseSeeder())->run();
        $this->assertSame(5, User::whereIn('email', $demoEmails)->count());
    }

    public function test_data_pengunjung_per_tanggal_uses_sql_group_by_and_excludes_dibatalkan_by_default(): void
    {
        $tiket = $this->buatTiketMaster('Tiket Rekap', 20000);
        $tanggalA = now()->addDays(2)->toDateString();
        $tanggalB = now()->addDays(3)->toDateString();

        $this->buatPenjualanTiket($tiket, 'terverifikasi', 2, $tanggalA, 'online');
        $this->buatPenjualanTiket($tiket, 'selesai', 3, $tanggalA, 'loket');
        $this->buatPenjualanTiket($tiket, 'menunggu', 4, $tanggalA, 'online');
        $this->buatPenjualanTiket($tiket, 'dibatalkan', 50, $tanggalA, 'online');
        $this->buatPenjualanTiket($tiket, 'dibatalkan', 9, $tanggalB, 'loket');

        $rows = app(LaporanService::class)->dataPengunjungPerTanggal([]);

        // Hanya 1 tanggal yang memiliki transaksi tidak dibatalkan
        $this->assertCount(1, $rows);
        $baris = $rows->first();

        $this->assertIsArray($baris);
        $this->assertSame([
            'tanggal',
            'jumlah_transaksi',
            'pengunjung_online',
            'pengunjung_loket',
            'total_pengunjung',
            'total_nilai',
        ], array_keys($baris));

        $this->assertSame($tanggalA, $baris['tanggal']);
        $this->assertSame(3, $baris['jumlah_transaksi']); // 2 + 3 + 4 transaksi tidak dibatalkan
        $this->assertSame(6, $baris['pengunjung_online']); // 2 online + 4 online menunggu (50 dibatalkan dikecualikan)
        $this->assertSame(3, $baris['pengunjung_loket']);
        $this->assertSame(9, $baris['total_pengunjung']);
        $this->assertEquals(180000.0, $baris['total_nilai']);

        // Filter status eksplisit dapat menampilkan baris dibatalkan bila diminta
        $rowsBatal = app(LaporanService::class)->dataPengunjungPerTanggal(['status' => 'dibatalkan']);
        $this->assertCount(2, $rowsBatal);
    }
}
