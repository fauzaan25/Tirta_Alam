<?php

namespace Tests\Feature;

use App\Models\FasilitasSewa;
use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\Tiket;
use App\Models\User;
use App\Services\PembayaranLoketBackfillService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoketPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    private User $pengunjung;

    private Tiket $tiketMaster;

    private FasilitasSewa $fasilitas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung']);

        $this->tiketMaster = Tiket::create([
            'nama_tiket' => 'Tiket Loket Uji',
            'harga' => 25000,
            'keterangan' => 'Tiket masuk uji loket',
            'aktif' => true,
        ]);

        $this->fasilitas = FasilitasSewa::create([
            'jenis' => 'penginapan',
            'nama' => 'Villa Uji Loket',
            'fasilitas' => 'Kamar, kamar mandi, AC',
            'harga' => 300000,
            'status_ketersediaan' => 'tersedia',
        ]);
    }

    private function buatTransaksiLamaTiket(string $status, string $sumber = 'loket'): PembelianTiket
    {
        return PembelianTiket::create([
            'kode_tiket' => PembelianTiket::generateKodeTiket(),
            'user_id' => $sumber === 'online' ? $this->pengunjung->id : null,
            'nama_pembeli' => 'Pelanggan Lama',
            'tiket_id' => $this->tiketMaster->id,
            'jumlah' => 3,
            'total_harga' => 75000,
            'tanggal_kunjungan' => now()->subDays(2)->toDateString(),
            'sumber' => $sumber,
            'status' => $status,
            'dibuat_oleh' => $this->kasir->id,
        ]);
    }

    private function buatTransaksiLamaSewa(string $status, string $sumber = 'loket'): Penyewaan
    {
        return Penyewaan::create([
            'kode_sewa' => Penyewaan::generateKodeSewa(),
            'user_id' => $sumber === 'online' ? $this->pengunjung->id : null,
            'fasilitas_sewa_id' => $this->fasilitas->id,
            'nama_penyewa' => 'Penyewa Lama',
            'no_telepon' => '081234567890',
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
            'tanggal_selesai' => now()->subDays(4)->toDateString(),
            'total_harga' => 600000,
            'sumber' => $sumber,
            'status' => $status,
            'dibuat_oleh' => $this->kasir->id,
        ]);
    }

    public function test_loket_tiket_creates_verified_tunai_payment_and_sets_transaction_status(): void
    {
        $response = $this->actingAs($this->kasir)->post(route('pembelian-tiket.loket.store'), [
            'nama_pembeli' => 'Pak Walk-in',
            'tiket_id' => $this->tiketMaster->id,
            'jumlah' => 4,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
        ]);

        $pembelian = PembelianTiket::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('pembelian-tiket.show', $pembelian));
        $response->assertSessionHas('success');

        $this->assertSame('loket', $pembelian->sumber);
        $this->assertSame('terverifikasi', $pembelian->status);
        $this->assertNull($pembelian->user_id);
        $this->assertEquals(100000, (float) $pembelian->total_harga);

        $this->assertSame(1, Pembayaran::count());
        $bayar = Pembayaran::query()->sole();

        $this->assertSame('tiket', $bayar->payable_type);
        $this->assertSame($pembelian->id, (int) $bayar->payable_id);
        $this->assertSame('tunai', $bayar->metode);
        $this->assertSame('diverifikasi', $bayar->status);
        $this->assertNull($bayar->bukti_pembayaran);
        $this->assertSame($this->kasir->id, (int) $bayar->diverifikasi_oleh);
        $this->assertEquals(100000, (float) $bayar->jumlah);
        $this->assertInstanceOf(PembelianTiket::class, $bayar->fresh()->payable);

        // Pemesanan loket gratis pun tetap tercatat pembayarannya dan terverifikasi
        $gratis = Tiket::create([
            'nama_tiket' => 'Tiket Balita Gratis',
            'harga' => 0,
            'keterangan' => 'Gratis',
            'aktif' => true,
        ]);

        $this->actingAs($this->kasir)->post(route('pembelian-tiket.loket.store'), [
            'nama_pembeli' => 'Ibu Balita',
            'tiket_id' => $gratis->id,
            'jumlah' => 1,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
        ])->assertSessionHas('success');

        $pembelianGratis = PembelianTiket::where('tiket_id', $gratis->id)->sole();
        $this->assertSame('terverifikasi', $pembelianGratis->status);
        $this->assertSame(2, Pembayaran::count());
    }

    public function test_loket_sewa_creates_verified_tunai_payment_and_sets_transaction_status(): void
    {
        $mulai = now()->addDays(10)->toDateString();
        $selesai = now()->addDays(11)->toDateString();

        $response = $this->actingAs($this->admin)->post(route('penyewaan.loket.store'), [
            'fasilitas_sewa_id' => $this->fasilitas->id,
            'nama_penyewa' => 'Keluarga Santoso',
            'no_telepon' => '081298765432',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
        ]);

        $sewa = Penyewaan::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('penyewaan.show', $sewa));
        $response->assertSessionHas('success');

        $this->assertSame('loket', $sewa->sumber);
        $this->assertSame('terkonfirmasi', $sewa->status);
        $this->assertEquals(600000, (float) $sewa->total_harga); // 2 hari x 300.000

        $this->assertSame(1, Pembayaran::count());
        $bayar = Pembayaran::query()->sole();

        $this->assertSame('sewa', $bayar->payable_type);
        $this->assertSame($sewa->id, (int) $bayar->payable_id);
        $this->assertSame('tunai', $bayar->metode);
        $this->assertSame('diverifikasi', $bayar->status);
        $this->assertSame($this->admin->id, (int) $bayar->diverifikasi_oleh);
        $this->assertEquals(600000, (float) $bayar->jumlah);
        $this->assertInstanceOf(Penyewaan::class, $bayar->fresh()->payable);
    }

    public function test_loket_bentrok_rolls_back_transaction_without_leaving_orphan_payment(): void
    {
        $this->buatTransaksiLamaSewa('terkonfirmasi'); // tanggal subDays(5)..subDays(4)

        // Gunakan tanggal depan yang bentrok dengan sewa terkonfirmasi lain
        $awal = now()->addDays(20)->toDateString();
        $akhir = now()->addDays(21)->toDateString();

        $this->actingAs($this->kasir)->post(route('penyewaan.loket.store'), [
            'fasilitas_sewa_id' => $this->fasilitas->id,
            'nama_penyewa' => 'Pemesan Pertama',
            'no_telepon' => '081200000001',
            'tanggal_mulai' => $awal,
            'tanggal_selesai' => $akhir,
        ])->assertSessionHas('success');

        $jumlahSewaSebelum = Penyewaan::count();
        $jumlahBayarSebelum = Pembayaran::count();

        $this->actingAs($this->kasir)
            ->from(route('penyewaan.loket.create'))
            ->post(route('penyewaan.loket.store'), [
                'fasilitas_sewa_id' => $this->fasilitas->id,
                'nama_penyewa' => 'Pemesan Bentrok',
                'no_telepon' => '081200000002',
                'tanggal_mulai' => now()->addDays(21)->toDateString(),
                'tanggal_selesai' => now()->addDays(22)->toDateString(),
            ])
            ->assertRedirect(route('penyewaan.loket.create'))
            ->assertSessionHas('error')
            ->assertSessionHasErrors('tanggal_mulai');

        $this->assertSame($jumlahSewaSebelum, Penyewaan::count());
        $this->assertSame($jumlahBayarSebelum, Pembayaran::count());
    }

    public function test_manual_tunai_cannot_be_recorded_twice_for_same_transaction(): void
    {
        $tiket = $this->buatTransaksiLamaTiket('menunggu');

        $this->actingAs($this->kasir)->post(route('pembayaran.tunai.store'), [
            'payable_key' => 'tiket:'.$tiket->id,
            'catatan' => 'Bayar tunai pertama',
        ]);

        $this->assertSame(1, Pembayaran::count());
        $this->assertSame('terverifikasi', $tiket->fresh()->status);

        // Percobaan kedua ditolak karena sudah ada pembayaran diverifikasi
        $response = $this->actingAs($this->kasir)->from(route('pembayaran.tunai.create'))->post(
            route('pembayaran.tunai.store'),
            ['payable_key' => 'tiket:'.$tiket->id, 'catatan' => 'Bayar ulang']
        );

        $response->assertSessionHas('error');
        $this->assertSame(1, Pembayaran::count());
    }

    public function test_backfill_service_is_idempotent_and_only_targets_eligible_legacy_loket_rows(): void
    {
        // Baris yang HARUS di-backfill (4 baris)
        $tiketTerverifikasi = $this->buatTransaksiLamaTiket('terverifikasi');
        $tiketSelesai = $this->buatTransaksiLamaTiket('selesai');
        $sewaTerkonfirmasi = $this->buatTransaksiLamaSewa('terkonfirmasi');
        $sewaSelesai = $this->buatTransaksiLamaSewa('selesai');

        // Baris dengan pembayaran ditolak saja -> juga perlu pembayaran tunai diverifikasi (1 baris)
        $tiketDitolak = $this->buatTransaksiLamaTiket('terverifikasi');
        Pembayaran::create([
            'payable_type' => PembelianTiket::class, // FQCN lama
            'payable_id' => $tiketDitolak->id,
            'metode' => 'transfer_bank',
            'jumlah' => 75000,
            'tanggal_bayar' => now()->subDays(3),
            'status' => 'ditolak',
        ]);

        // Baris yang TIDAK boleh di-backfill
        $this->buatTransaksiLamaTiket('menunggu');
        $this->buatTransaksiLamaTiket('dibatalkan');
        $this->buatTransaksiLamaSewa('menunggu');
        $this->buatTransaksiLamaTiket('terverifikasi', 'online'); // sumber online

        // Sudah punya pembayaran diverifikasi ber-payable_type FQCN lama -> tidak boleh dobel
        $tiketSudahAda = $this->buatTransaksiLamaTiket('selesai');
        Pembayaran::create([
            'payable_type' => PembelianTiket::class,
            'payable_id' => $tiketSudahAda->id,
            'metode' => 'tunai',
            'jumlah' => 75000,
            'tanggal_bayar' => now()->subDays(2),
            'status' => 'diverifikasi',
        ]);

        $sewaSudahAda = $this->buatTransaksiLamaSewa('terkonfirmasi');
        Pembayaran::create([
            'payable_type' => Penyewaan::class,
            'payable_id' => $sewaSudahAda->id,
            'metode' => 'tunai',
            'jumlah' => 600000,
            'tanggal_bayar' => now()->subDays(2),
            'status' => 'diverifikasi',
        ]);

        $service = app(PembayaranLoketBackfillService::class);

        $dibuatPertama = $service->jalankan();
        $this->assertSame(5, $dibuatPertama);

        $totalSetelahPertama = Pembayaran::count();

        // Jalankan ulang (service dan Artisan command) -> tidak menambah baris baru (idempoten)
        $this->assertSame(0, $service->jalankan());
        $this->assertSame($totalSetelahPertama, Pembayaran::count());

        $this->artisan('pembayaran:backfill-loket')
            ->expectsOutputToContain('0 catatan pembayaran baru')
            ->assertExitCode(0);

        $this->assertSame($totalSetelahPertama, Pembayaran::count());

        // Verifikasi atribut baris hasil backfill
        foreach ([$tiketTerverifikasi, $tiketSelesai] as $t) {
            $pembayaranBaru = Pembayaran::query()
                ->where('payable_type', 'tiket')
                ->where('payable_id', $t->id)
                ->sole();

            $this->assertSame('tunai', $pembayaranBaru->metode);
            $this->assertSame('diverifikasi', $pembayaranBaru->status);
            $this->assertEquals(75000, (float) $pembayaranBaru->jumlah);
            $this->assertNull($pembayaranBaru->bukti_pembayaran);
        }

        foreach ([$sewaTerkonfirmasi, $sewaSelesai] as $s) {
            $this->assertSame(1, Pembayaran::query()
                ->where('payable_type', 'sewa')
                ->where('payable_id', $s->id)
                ->where('status', 'diverifikasi')
                ->count());
        }

        // Hanya satu pembayaran diverifikasi pada tiket yang sebelumnya ditolak
        $this->assertSame(1, Pembayaran::queryUntukPayable($tiketDitolak)->where('status', 'diverifikasi')->count());
    }

    public function test_backfill_migration_and_morph_alias_migration_work_correctly(): void
    {
        $tiket = $this->buatTransaksiLamaTiket('terverifikasi');
        $sewa = $this->buatTransaksiLamaSewa('terkonfirmasi');

        $migrasiBackfill = include database_path('migrations/2026_12_28_000002_backfill_pembayaran_loket_lama.php');
        $migrasiBackfill->up();
        $this->assertSame(2, Pembayaran::count());

        $migrasiBackfill->up(); // idempoten
        $this->assertSame(2, Pembayaran::count());
        $migrasiBackfill->down(); // down no-op, data tetap ada
        $this->assertSame(2, Pembayaran::count());

        // Simulasikan baris lama ber-FQCN lalu konversi ke alias melalui migrasi 000001
        DB::table('pembayaran')->where('payable_type', 'tiket')->update(['payable_type' => PembelianTiket::class]);
        DB::table('pembayaran')->where('payable_type', 'sewa')->update(['payable_type' => Penyewaan::class]);

        $migrasiMorph = include database_path('migrations/2026_12_28_000001_convert_pembayaran_payable_type_to_morph_aliases.php');
        $migrasiMorph->up();

        $this->assertSame(['tiket', 'sewa'], Pembayaran::query()->orderBy('id')->pluck('payable_type')->all());

        $migrasiMorph->down();
        $this->assertSame([PembelianTiket::class, Penyewaan::class], Pembayaran::query()->orderBy('id')->pluck('payable_type')->all());

        // Baris yang sudah dikonversi kembali ke FQCN tetap ter-backfill dengan benar tanpa dobel
        Pembayaran::query()->delete();
        DB::table('pembayaran')->insert([
            'payable_type' => PembelianTiket::class,
            'payable_id' => $tiket->id,
            'metode' => 'tunai',
            'jumlah' => 75000,
            'tanggal_bayar' => now(),
            'status' => 'diverifikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(1, app(PembayaranLoketBackfillService::class)->jalankan());
        $this->assertSame(2, Pembayaran::count());
        $this->assertSame(1, Pembayaran::queryUntukPayable($tiket)->where('status', 'diverifikasi')->count());
        $this->assertSame(1, Pembayaran::queryUntukPayable($sewa)->where('status', 'diverifikasi')->count());
    }
}
