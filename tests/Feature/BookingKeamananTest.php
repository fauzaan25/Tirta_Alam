<?php

namespace Tests\Feature;

use App\Http\Controllers\PenyewaanController;
use App\Http\Requests\Penyewaan\StorePenyewaanOnlineRequest;
use App\Models\FasilitasSewa;
use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\Tiket;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\PenyewaanService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class BookingKeamananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    private User $pengunjung;

    private Tiket $tiketBerbayar;

    private Tiket $tiketGratis;

    private FasilitasSewa $aula;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Pengunjung Uji']);

        $this->tiketBerbayar = Tiket::create([
            'nama_tiket' => 'Tiket Reguler Uji',
            'harga' => 20000,
            'keterangan' => 'Tiket berbayar',
            'aktif' => true,
        ]);

        $this->tiketGratis = Tiket::create([
            'nama_tiket' => 'Tiket Anak Gratis Uji',
            'harga' => 0,
            'keterangan' => 'Tiket gratis balita',
            'aktif' => true,
        ]);

        $this->aula = FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Serbaguna Uji',
            'fasilitas' => 'Sound system, kursi 200',
            'harga' => 200000,
            'status_ketersediaan' => 'tersedia',
        ]);
    }

    private function buatTiketUser(User $user, string $status, ?int $hargaSatuan = null): PembelianTiket
    {
        $harga = $hargaSatuan ?? (float) $this->tiketBerbayar->harga;

        return PembelianTiket::create([
            'kode_tiket' => PembelianTiket::generateKodeTiket(),
            'user_id' => $user->id,
            'nama_pembeli' => $user->nama,
            'tiket_id' => $this->tiketBerbayar->id,
            'jumlah' => 1,
            'total_harga' => $harga,
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
            'sumber' => 'online',
            'status' => $status,
            'dibuat_oleh' => $user->id,
        ]);
    }

    private function buatSewaUser(User $user, string $status, string $mulai, string $selesai): Penyewaan
    {
        return Penyewaan::create([
            'kode_sewa' => Penyewaan::generateKodeSewa(),
            'user_id' => $user->id,
            'fasilitas_sewa_id' => $this->aula->id,
            'nama_penyewa' => $user->nama,
            'no_telepon' => '081234567890',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'total_harga' => (float) $this->aula->harga,
            'sumber' => 'online',
            'status' => $status,
            'dibuat_oleh' => $user->id,
        ]);
    }

    private function ubahCreatedAt(string $tabel, int $id, \DateTimeInterface $waktu): void
    {
        DB::table($tabel)->where('id', $id)->update(['created_at' => $waktu, 'updated_at' => $waktu]);
    }

    public function test_booking_kedaluwarsa_command_cancels_only_stale_unpaid_menunggu_bookings(): void
    {
        $lama = now()->subHours(30);

        $tiketKedaluwarsa = $this->buatTiketUser($this->pengunjung, 'menunggu');
        $this->ubahCreatedAt('pembelian_tiket', $tiketKedaluwarsa->id, $lama);

        $sewaKedaluwarsa = $this->buatSewaUser(
            $this->pengunjung,
            'menunggu',
            now()->addDays(10)->toDateString(),
            now()->addDays(11)->toDateString()
        );
        $this->ubahCreatedAt('penyewaan', $sewaKedaluwarsa->id, $lama);

        // Masih baru (< 24 jam) -> tidak dibatalkan
        $tiketBaru = $this->buatTiketUser($this->pengunjung, 'menunggu');
        $this->ubahCreatedAt('pembelian_tiket', $tiketBaru->id, now()->subHours(2));

        // Lama tetapi sudah memiliki pembayaran diverifikasi -> tidak dibatalkan
        $tiketAdaBayar = $this->buatTiketUser($this->pengunjung, 'menunggu');
        $this->ubahCreatedAt('pembelian_tiket', $tiketAdaBayar->id, $lama);
        Pembayaran::create([
            'payable_type' => $tiketAdaBayar->getMorphClass(),
            'payable_id' => $tiketAdaBayar->id,
            'metode' => 'tunai',
            'jumlah' => 20000,
            'tanggal_bayar' => $lama,
            'status' => 'diverifikasi',
        ]);

        // Status bukan menunggu -> tidak disentuh
        $tiketTerverifikasi = $this->buatTiketUser($this->pengunjung, 'terverifikasi');
        $this->ubahCreatedAt('pembelian_tiket', $tiketTerverifikasi->id, $lama);

        $sewaTerkonfirmasi = $this->buatSewaUser(
            $this->pengunjung,
            'terkonfirmasi',
            now()->addDays(20)->toDateString(),
            now()->addDays(21)->toDateString()
        );
        $this->ubahCreatedAt('penyewaan', $sewaTerkonfirmasi->id, $lama);

        $this->artisan('booking:kedaluwarsa')
            ->expectsOutputToContain('1 tiket, 1 penyewaan')
            ->assertExitCode(0);

        $this->assertSame('dibatalkan', $tiketKedaluwarsa->fresh()->status);
        $this->assertSame('dibatalkan', $sewaKedaluwarsa->fresh()->status);

        $this->assertSame('menunggu', $tiketBaru->fresh()->status);
        $this->assertSame('menunggu', $tiketAdaBayar->fresh()->status);
        $this->assertSame('terverifikasi', $tiketTerverifikasi->fresh()->status);
        $this->assertSame('terkonfirmasi', $sewaTerkonfirmasi->fresh()->status);
    }

    public function test_booking_kedaluwarsa_is_scheduled_hourly(): void
    {
        $events = app(Schedule::class)->events();
        $jadwal = collect($events)->first(
            fn ($event) => str_contains((string) $event->command, 'booking:kedaluwarsa')
        );

        $this->assertNotNull($jadwal, 'Perintah booking:kedaluwarsa harus terdaftar pada scheduler.');
        $this->assertSame('0 * * * *', $jadwal->expression);
    }

    public function test_max_three_combined_pending_bookings_limit_applies_to_online_tiket_and_sewa(): void
    {
        // Kombinasi 1 tiket menunggu + 2 sewa menunggu = 3 pesanan menunggu
        $this->buatTiketUser($this->pengunjung, 'menunggu');
        $this->buatSewaUser($this->pengunjung, 'menunggu', now()->addDays(30)->toDateString(), now()->addDays(30)->toDateString());
        $this->buatSewaUser($this->pengunjung, 'menunggu', now()->addDays(32)->toDateString(), now()->addDays(32)->toDateString());

        // Baris berstatus lain tidak ikut dihitung
        $this->buatTiketUser($this->pengunjung, 'terverifikasi');
        $this->buatTiketUser($this->pengunjung, 'dibatalkan');

        $this->assertSame(3, $this->pengunjung->fresh()->jumlahBookingMenunggu());

        // Pengunjung lain tidak terpengaruh batas milik user ini (isolasi per user)
        $pengunjungLain = User::factory()->create(['role' => 'pengunjung']);
        $this->assertSame(0, $pengunjungLain->jumlahBookingMenunggu());

        // Pembelian tiket online ke-4 ditolak
        $tiketSebelum = PembelianTiket::count();
        $this->actingAs($this->pengunjung)
            ->from(route('pembelian-tiket.pengunjung.create'))
            ->post(route('pembelian-tiket.pengunjung.store'), [
                'tiket_id' => $this->tiketBerbayar->id,
                'jumlah' => 2,
                'tanggal_kunjungan' => now()->addDays(3)->toDateString(),
            ])
            ->assertRedirect(route('pembelian-tiket.pengunjung.create'))
            ->assertSessionHas('error')
            ->assertSessionHasErrors('jumlah');
        $this->assertSame($tiketSebelum, PembelianTiket::count());

        // Pengajuan sewa online ke-4 (gabungan) juga ditolak
        $sewaSebelum = Penyewaan::count();
        $this->actingAs($this->pengunjung)
            ->from(route('sewa.show', $this->aula))
            ->post(route('penyewaan.pengunjung.store', $this->aula), [
                'nama_penyewa' => $this->pengunjung->nama,
                'no_telepon' => '081234567890',
                'tanggal_mulai' => now()->addDays(40)->toDateString(),
                'tanggal_selesai' => now()->addDays(41)->toDateString(),
            ])
            ->assertSessionHas('error')
            ->assertSessionHasErrors('tanggal_mulai');
        $this->assertSame($sewaSebelum, Penyewaan::count());

        // Batalkan satu booking menunggu -> slot terbuka kembali
        $tiketMenunggu = PembelianTiket::where('user_id', $this->pengunjung->id)->where('status', 'menunggu')->firstOrFail();
        $tiketMenunggu->update(['status' => 'dibatalkan']);

        $this->assertSame(2, $this->pengunjung->fresh()->jumlahBookingMenunggu());

        $this->actingAs($this->pengunjung)->post(route('pembelian-tiket.pengunjung.store'), [
            'tiket_id' => $this->tiketBerbayar->id,
            'jumlah' => 1,
            'tanggal_kunjungan' => now()->addDays(3)->toDateString(),
        ])->assertSessionHas('success')->assertSessionHasNoErrors();

        $this->assertSame(3, $this->pengunjung->fresh()->jumlahBookingMenunggu());
    }

    public function test_free_online_ticket_is_auto_verified_without_payment_and_does_not_consume_pending_quota(): void
    {
        $this->assertSame(0, $this->pengunjung->jumlahBookingMenunggu());

        // Beli 4 tiket gratis berturut-turut: semuanya langsung terverifikasi sehingga kuota menunggu tetap 0
        for ($i = 0; $i < 4; $i++) {
            $response = $this->actingAs($this->pengunjung)->post(route('pembelian-tiket.pengunjung.store'), [
                'tiket_id' => $this->tiketGratis->id,
                'jumlah' => 2,
                'tanggal_kunjungan' => now()->addDay()->toDateString(),
            ]);

            $pembelian = PembelianTiket::query()->where('tiket_id', $this->tiketGratis->id)->latest('id')->firstOrFail();
            $response->assertRedirect(route('pembelian-tiket.pengunjung.show', $pembelian));
            $response->assertSessionHas('success');

            $this->assertSame('terverifikasi', $pembelian->status);
            $this->assertEquals(0, (float) $pembelian->total_harga);
        }

        $this->assertSame(0, $this->pengunjung->fresh()->jumlahBookingMenunggu());
        $this->assertSame(0, Pembayaran::count());
        $this->assertDatabaseHas('pembelian_tiket', [
            'tiket_id' => $this->tiketGratis->id,
            'status' => 'terverifikasi',
            'total_harga' => 0,
        ]);

        // Namun bila sudah punya 3 booking menunggu lain, cek kuota tetap dijalankan sebelum pembuatan
        for ($i = 0; $i < 3; $i++) {
            $this->buatTiketUser($this->pengunjung, 'menunggu');
        }

        $this->actingAs($this->pengunjung)->post(route('pembelian-tiket.pengunjung.store'), [
            'tiket_id' => $this->tiketGratis->id,
            'jumlah' => 1,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
        ])->assertSessionHas('error');

        $this->assertSame(4, PembelianTiket::where('tiket_id', $this->tiketGratis->id)->count());
    }

    public function test_duplicate_online_payment_upload_is_blocked_and_orphan_uploaded_files_are_cleaned(): void
    {
        Storage::fake('local');

        $tiket = $this->buatTiketUser($this->pengunjung, 'menunggu');
        $urlBayar = route('pembayaran.pengunjung.store', ['jenis' => 'tiket', 'id' => $tiket->id]);

        $responsePertama = $this->actingAs($this->pengunjung)->post($urlBayar, [
            'metode' => 'transfer_bank',
            'bukti_pembayaran' => UploadedFile::fake()->image('struk-transfer.jpg', 800, 600),
            'catatan' => 'Transfer dari BCA',
        ]);

        $responsePertama->assertSessionHas('success');
        $this->assertSame(1, Pembayaran::count());

        $bayarPertama = Pembayaran::sole();
        $this->assertSame('menunggu', $bayarPertama->status);
        $this->assertSame('tiket', $bayarPertama->payable_type);
        $this->assertNotSame('struk-transfer.jpg', basename((string) $bayarPertama->bukti_pembayaran));
        Storage::disk('local')->assertExists($bayarPertama->bukti_pembayaran);

        // Unggah kedua via HTTP ditolak karena masih ada bukti menunggu
        $this->actingAs($this->pengunjung)->post($urlBayar, [
            'metode' => 'qris',
            'bukti_pembayaran' => UploadedFile::fake()->image('struk-kedua.jpg', 800, 600),
        ])->assertSessionHas('error');

        $this->assertSame(1, Pembayaran::count());
        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-pembayaran'));

        // Uji langsung ke service (simulasi dua request lolos pre-check controller bersamaan):
        // file yang sempat terunggah harus dihapus kembali oleh service ketika transaksi gagal.
        $service = app(PembayaranService::class);

        try {
            $service->buatPembayaranOnline(
                $tiket->fresh(),
                'transfer_bank',
                UploadedFile::fake()->image('balapan.jpg', 600, 600)
            );
            $this->fail('Diharapkan InvalidArgumentException karena pembayaran duplikat.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('proses verifikasi', $e->getMessage());
        }

        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-pembayaran'));
        $this->assertSame(1, Pembayaran::count());

        // Transaksi yang sudah tidak menunggu juga ditolak service & tidak meninggalkan file yatim
        $tiketSelesai = $this->buatTiketUser($this->pengunjung, 'terverifikasi');
        try {
            $service->buatPembayaranOnline(
                $tiketSelesai,
                'qris',
                UploadedFile::fake()->image('terlambat.jpg', 600, 600)
            );
            $this->fail('Diharapkan InvalidArgumentException untuk transaksi non-menunggu.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak lagi berstatus menunggu', $e->getMessage());
        }

        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-pembayaran'));

        // Setelah pembayaran pertama DITOLAK, pengunjung boleh mengunggah ulang bukti baru
        $bayarPertama->update(['status' => 'ditolak']);
        $this->actingAs($this->pengunjung)->post($urlBayar, [
            'metode' => 'qris',
            'bukti_pembayaran' => UploadedFile::fake()->image('unggah-ulang.png', 800, 600),
        ])->assertSessionHas('success');

        $this->assertSame(2, Pembayaran::count());
        $this->assertCount(2, Storage::disk('local')->allFiles('bukti-pembayaran'));
    }

    public function test_online_sewa_bentrok_and_stale_unavailable_guards_run_inside_transaction(): void
    {
        $mulai = now()->addDays(5)->toDateString();
        $selesai = now()->addDays(7)->toDateString();

        $this->buatSewaUser($this->pengunjung, 'terkonfirmasi', $mulai, $selesai);

        $pengunjungLain = User::factory()->create(['role' => 'pengunjung', 'no_telepon' => '081299991111']);

        // 1. Penolakan bentrok online via HTTP (pre-check dengan pesan standar)
        $this->actingAs($pengunjungLain)
            ->from(route('sewa.show', $this->aula))
            ->post(route('penyewaan.pengunjung.store', $this->aula), [
                'nama_penyewa' => 'Pengunjung Kedua',
                'no_telepon' => '081299991111',
                'tanggal_mulai' => now()->addDays(6)->toDateString(),
                'tanggal_selesai' => now()->addDays(8)->toDateString(),
            ])
            ->assertSessionHas('error')
            ->assertSessionHasErrors('tanggal_mulai');

        $this->assertSame(PenyewaanService::PESAN_BENTROK, session('error'));
        $this->assertSame(1, Penyewaan::count());

        // 2. Inner guard "bentrok" di dalam transaksi terkunci (pada method storeOnline):
        // buat pre-check isBentrok() mengembalikan false (simulasi jadwal masih kosong saat pre-check),
        // lalu kembalikan hasil asli saat re-check di dalam transaksi (sudah ada pemesan lain yang commit).
        $serviceAsli = app(PenyewaanService::class);
        $mockSewa = \Mockery::mock($serviceAsli)->makePartial();
        $panggilan = 0;
        $mockSewa->shouldReceive('isBentrok')->andReturnUsing(function ($fasilitasId, $t1, $t2) use (&$panggilan, $serviceAsli) {
            $panggilan++;
            if ($panggilan === 1) {
                return false; // lolos pre-check controller
            }

            return $serviceAsli->isBentrok($fasilitasId, $t1, $t2); // re-check di dalam transaksi
        });
        $this->app->instance(PenyewaanService::class, $mockSewa);

        $requestBentrok = $this->buatFormRequestTervalidasi(StorePenyewaanOnlineRequest::class, $pengunjungLain, [
            'nama_penyewa' => 'Pengunjung Kedua',
            'no_telepon' => '081299991111',
            'tanggal_mulai' => now()->addDays(6)->toDateString(),
            'tanggal_selesai' => now()->addDays(8)->toDateString(),
        ]);

        $jumlahSebelum = Penyewaan::count();
        $this->actingAs($pengunjungLain);
        $responseBentrok = app(PenyewaanController::class)->storeOnline($requestBentrok, $this->aula->fresh());

        $this->assertSame(2, $panggilan, 'isBentrok harus dipanggil ulang di dalam transaksi terkunci.');
        $this->assertSame(PenyewaanService::PESAN_BENTROK, $responseBentrok->getSession()->get('error'));
        $this->assertNotNull($responseBentrok->getSession()->get('errors')->getBag('default')->first('tanggal_mulai'));
        $this->assertSame($jumlahSebelum, Penyewaan::count());

        // 3. Inner guard "tidak_tersedia" di dalam transaksi:
        // model yang diterima controller masih "tersedia" (stale), padahal row DB sudah berubah.
        $this->app->instance(PenyewaanService::class, $serviceAsli);

        $staleModel = FasilitasSewa::query()->findOrFail($this->aula->id);
        DB::table('fasilitas_sewa')->where('id', $this->aula->id)->update(['status_ketersediaan' => 'tidak_tersedia']);
        $this->assertSame('tersedia', $staleModel->status_ketersediaan);

        $requestTidakTersedia = $this->buatFormRequestTervalidasi(StorePenyewaanOnlineRequest::class, $pengunjungLain, [
            'nama_penyewa' => 'Pengunjung Kedua',
            'no_telepon' => '081299991111',
            'tanggal_mulai' => now()->addDays(50)->toDateString(),
            'tanggal_selesai' => now()->addDays(51)->toDateString(),
        ]);

        $responseTidakTersedia = app(PenyewaanController::class)->storeOnline($requestTidakTersedia, $staleModel);

        $this->assertTrue($responseTidakTersedia->isRedirect(route('sewa.show', $this->aula)));
        $this->assertNotNull($responseTidakTersedia->getSession()->get('error'));
        $this->assertSame($jumlahSebelum, Penyewaan::count());
    }

    /**
     * @param  class-string<StorePenyewaanOnlineRequest>  $kelasRequest
     */
    private function buatFormRequestTervalidasi(string $kelasRequest, User $user, array $data): StorePenyewaanOnlineRequest
    {
        $request = $kelasRequest::create('/sewa/'.$this->aula->id, 'POST', $data);
        $request->setContainer(app());
        $request->setUserResolver(fn () => $user);
        $request->validateResolved();

        return $request;
    }

    public function test_buat_dengan_kode_unik_retries_unique_violation_in_new_transaction(): void
    {
        PembelianTiket::create([
            'kode_tiket' => 'TA-KODE-TETAP-001',
            'user_id' => null,
            'nama_pembeli' => 'Baris Awal',
            'tiket_id' => $this->tiketBerbayar->id,
            'jumlah' => 1,
            'total_harga' => 20000,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'sumber' => 'loket',
            'status' => 'terverifikasi',
            'dibuat_oleh' => $this->kasir->id,
        ]);

        $jumlahPercobaan = 0;

        $hasil = PembelianTiket::buatDenganKodeUnik(function () use (&$jumlahPercobaan) {
            $jumlahPercobaan++;

            return DB::transaction(function () use ($jumlahPercobaan) {
                $kode = $jumlahPercobaan === 1
                    ? 'TA-KODE-TETAP-001' // sengaja bentrok pada percobaan pertama
                    : PembelianTiket::generateKodeTiket();

                return PembelianTiket::create([
                    'kode_tiket' => $kode,
                    'user_id' => null,
                    'nama_pembeli' => 'Hasil Retry',
                    'tiket_id' => $this->tiketBerbayar->id,
                    'jumlah' => 1,
                    'total_harga' => 20000,
                    'tanggal_kunjungan' => now()->addDay()->toDateString(),
                    'sumber' => 'loket',
                    'status' => 'menunggu',
                    'dibuat_oleh' => $this->kasir->id,
                ]);
            });
        });

        $this->assertSame(2, $jumlahPercobaan);
        $this->assertNotSame('TA-KODE-TETAP-001', $hasil->kode_tiket);
        $this->assertDatabaseHas('pembelian_tiket', ['kode_tiket' => $hasil->kode_tiket, 'nama_pembeli' => 'Hasil Retry']);
        $this->assertSame(1, PembelianTiket::where('kode_tiket', 'TA-KODE-TETAP-001')->count());
        $this->assertSame(2, PembelianTiket::count());

        // Bila melebihi batas percobaan, exception UniqueConstraintViolationException dilempar ulang
        $kodeTetap = 'SWA-KODE-TETAP-999';
        Penyewaan::create([
            'kode_sewa' => $kodeTetap,
            'user_id' => null,
            'fasilitas_sewa_id' => $this->aula->id,
            'nama_penyewa' => 'Penyewa Awal',
            'no_telepon' => '081200000000',
            'tanggal_mulai' => now()->addDays(60)->toDateString(),
            'tanggal_selesai' => now()->addDays(60)->toDateString(),
            'total_harga' => 200000,
            'sumber' => 'loket',
            'status' => 'menunggu',
            'dibuat_oleh' => $this->kasir->id,
        ]);

        $sisaPercobaan = 0;
        try {
            Penyewaan::buatDenganKodeUnik(function () use (&$sisaPercobaan, $kodeTetap) {
                $sisaPercobaan++;

                return DB::transaction(fn () => Penyewaan::create([
                    'kode_sewa' => $kodeTetap, // selalu bentrok
                    'user_id' => null,
                    'fasilitas_sewa_id' => $this->aula->id,
                    'nama_penyewa' => 'Selalu Bentrok',
                    'no_telepon' => '081200000000',
                    'tanggal_mulai' => now()->addDays(60)->toDateString(),
                    'tanggal_selesai' => now()->addDays(60)->toDateString(),
                    'total_harga' => 200000,
                    'sumber' => 'loket',
                    'status' => 'menunggu',
                    'dibuat_oleh' => $this->kasir->id,
                ]));
            }, 3);
            $this->fail('Diharapkan UniqueConstraintViolationException setelah percobaan habis.');
        } catch (UniqueConstraintViolationException $e) {
            $this->assertSame(3, $sisaPercobaan);
            $this->assertSame(1, Penyewaan::where('kode_sewa', $kodeTetap)->count());
        }
    }

    public function test_sensitive_post_routes_have_throttle_middleware_and_register_throttles_requests(): void
    {
        $rute = Route::getRoutes();

        $ekspektasi = [
            ['POST', 'register', 'throttle:6,1'],
            ['POST', 'beli-tiket', 'throttle:20,1'],
            ['POST', 'sewa/{fasilitasSewa}', 'throttle:20,1'],
            ['POST', 'bayar/{jenis}/{id}', 'throttle:20,1'],
            ['POST', 'pembelian-tiket/loket', 'throttle:30,1'],
            ['POST', 'penyewaan/loket', 'throttle:30,1'],
        ];

        foreach ($ekspektasi as [$metode, $uri, $middlewareThrottle]) {
            $cocok = null;
            foreach ($rute as $r) {
                if ($r->uri() === $uri && in_array($metode, $r->methods(), true)) {
                    $cocok = $r;
                    break;
                }
            }

            $this->assertNotNull($cocok, "Rute {$metode} /{$uri} tidak ditemukan.");
            $this->assertContains($middlewareThrottle, $cocok->gatherMiddleware(), "Rute {$metode} /{$uri} harus memiliki {$middlewareThrottle}.");
        }

        // Uji fungsional throttle register: 6 request pertama tidak 429, request ke-7 dibatasi (429)
        for ($i = 1; $i <= 6; $i++) {
            $response = $this->post('/register', ['email' => 'bukan-email-valid']);
            $this->assertNotSame(429, $response->getStatusCode(), "Request register ke-{$i} seharusnya belum kena throttle.");
        }

        $this->post('/register', ['email' => 'bukan-email-valid'])->assertStatus(429);
    }
}
