<?php

namespace Tests\Feature;

use App\Models\FasilitasSewa;
use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\Tiket;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $owner;

    protected User $kasir;

    protected User $pengunjung;

    protected User $pengunjungLain;

    protected PembelianTiket $pembelianTiket;

    protected Penyewaan $penyewaan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Test']);
        $this->owner = User::factory()->create(['role' => 'owner', 'nama' => 'Owner Test']);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'nama' => 'Kasir Test']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Budi Pengunjung']);
        $this->pengunjungLain = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Siti Pengunjung']);

        $tiket = Tiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'harga' => 20000,
            'aktif' => true,
        ]);

        $this->pembelianTiket = PembelianTiket::create([
            'kode_tiket' => 'TA-20261120-0001',
            'user_id' => $this->pengunjung->id,
            'nama_pembeli' => $this->pengunjung->nama,
            'tiket_id' => $tiket->id,
            'jumlah' => 2,
            'total_harga' => 40000,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        $aula = FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Utama Bale Tirta',
            'fasilitas' => 'Sound system & kursi.',
            'harga' => 1500000,
            'status_ketersediaan' => 'tersedia',
        ]);

        $this->penyewaan = Penyewaan::create([
            'kode_sewa' => 'SWA-20261120-0001',
            'user_id' => $this->pengunjung->id,
            'fasilitas_sewa_id' => $aula->id,
            'nama_penyewa' => $this->pengunjung->nama,
            'no_telepon' => '081234567890',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'total_harga' => 3000000,
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);
    }

    public function test_pengunjung_can_upload_proof_for_tiket_and_kasir_verification_updates_tiket_status(): void
    {
        Storage::fake(PembayaranService::STORAGE_DISK);

        // Halaman bayar menampilkan tagihan & info rekening dari config
        $formPage = $this->actingAs($this->pengunjung)->get("/bayar/tiket/{$this->pembelianTiket->id}");
        $formPage->assertStatus(200);
        $formPage->assertSee('TA-20261120-0001');
        $formPage->assertSee('Rp40.000');
        $formPage->assertSee('Bank BRI');

        // Unggah bukti gambar dengan nama asli khusus untuk memastikan nama file di-random
        $file = UploadedFile::fake()->image('rahasia_pribadi_budi.png', 600, 800);

        $upload = $this->actingAs($this->pengunjung)->post("/bayar/tiket/{$this->pembelianTiket->id}", [
            'metode' => 'transfer_bank',
            'bukti_pembayaran' => $file,
            'catatan' => 'Transfer dari BRI a.n. Budi',
        ]);

        $upload->assertRedirect(route('pembelian-tiket.pengunjung.show', $this->pembelianTiket));

        $pembayaran = Pembayaran::first();
        $this->assertNotNull($pembayaran);
        $this->assertEquals('menunggu', $pembayaran->status);
        $this->assertEquals('transfer_bank', $pembayaran->metode);
        $this->assertEquals(40000, (int) $pembayaran->jumlah);
        $this->assertStringNotContainsString('rahasia_pribadi_budi', $pembayaran->bukti_pembayaran);
        Storage::disk(PembayaranService::STORAGE_DISK)->assertExists($pembayaran->bukti_pembayaran);

        // Privasi bukti: pemilik & kasir boleh mengakses, pengunjung lain ditolak 403
        $this->actingAs($this->pengunjung)->get("/pembayaran/{$pembayaran->id}/bukti")->assertStatus(200);
        $this->actingAs($this->kasir)->get("/pembayaran/{$pembayaran->id}/bukti")->assertStatus(200);
        $this->actingAs($this->pengunjungLain)->get("/pembayaran/{$pembayaran->id}/bukti")->assertStatus(403);

        // Kasir memverifikasi pembayaran -> status pembelian tiket ikut berubah jadi terverifikasi
        $verify = $this->actingAs($this->kasir)->patch("/pembayaran/{$pembayaran->id}/verifikasi", [
            'catatan' => 'Dana masuk BRI sesuai nominal.',
        ]);
        $verify->assertRedirect(route('pembayaran.show', $pembayaran));

        $pembayaran->refresh();
        $this->pembelianTiket->refresh();
        $this->assertEquals('diverifikasi', $pembayaran->status);
        $this->assertEquals($this->kasir->id, $pembayaran->diverifikasi_oleh);
        $this->assertEquals('terverifikasi', $this->pembelianTiket->status);
    }

    public function test_rejected_payment_allows_pengunjung_to_reupload_pdf_and_verifies_penyewaan(): void
    {
        Storage::fake(PembayaranService::STORAGE_DISK);

        $buktiPertama = UploadedFile::fake()->image('buram.jpg');
        $this->actingAs($this->pengunjung)->post("/bayar/sewa/{$this->penyewaan->id}", [
            'metode' => 'qris',
            'bukti_pembayaran' => $buktiPertama,
        ])->assertRedirect(route('penyewaan.pengunjung.show', $this->penyewaan));

        $pembayaranPertama = Pembayaran::latest('id')->first();

        // Tolak tanpa catatan -> validasi gagal
        $this->actingAs($this->kasir)->patch("/pembayaran/{$pembayaranPertama->id}/tolak", [
            'catatan' => '',
        ])->assertSessionHasErrors('catatan');

        // Tolak dengan catatan valid
        $this->actingAs($this->kasir)->patch("/pembayaran/{$pembayaranPertama->id}/tolak", [
            'catatan' => 'Foto bukti transfer buram, mohon unggah ulang.',
        ])->assertRedirect(route('pembayaran.show', $pembayaranPertama));

        $this->assertEquals('ditolak', $pembayaranPertama->fresh()->status);
        $this->assertEquals('menunggu', $this->penyewaan->fresh()->status);

        // Pengunjung bisa membuka form bayar lagi (melihat alasan penolakan) dan mengunggah ulang PDF
        $reuploadForm = $this->actingAs($this->pengunjung)->get("/bayar/sewa/{$this->penyewaan->id}");
        $reuploadForm->assertStatus(200);
        $reuploadForm->assertSee('Foto bukti transfer buram');

        $buktiPdf = UploadedFile::fake()->create('struk_resmi.pdf', 500, 'application/pdf');
        $this->actingAs($this->pengunjung)->post("/bayar/sewa/{$this->penyewaan->id}", [
            'metode' => 'transfer_bank',
            'bukti_pembayaran' => $buktiPdf,
        ])->assertRedirect(route('penyewaan.pengunjung.show', $this->penyewaan));

        $pembayaranKedua = Pembayaran::latest('id')->first();
        $this->assertNotEquals($pembayaranPertama->id, $pembayaranKedua->id);
        $this->assertTrue($pembayaranKedua->is_pdf);

        // Kasir memverifikasi -> status penyewaan otomatis berubah menjadi terkonfirmasi
        $this->actingAs($this->kasir)->patch("/pembayaran/{$pembayaranKedua->id}/verifikasi")
            ->assertRedirect(route('pembayaran.show', $pembayaranKedua));

        $this->assertEquals('diverifikasi', $pembayaranKedua->fresh()->status);
        $this->assertEquals('terkonfirmasi', $this->penyewaan->fresh()->status);
    }

    public function test_upload_validates_file_mime_and_max_2mb_size(): void
    {
        Storage::fake(PembayaranService::STORAGE_DISK);

        $fileSalahFormat = UploadedFile::fake()->create('script.txt', 50, 'text/plain');
        $this->actingAs($this->pengunjung)->post("/bayar/tiket/{$this->pembelianTiket->id}", [
            'metode' => 'transfer_bank',
            'bukti_pembayaran' => $fileSalahFormat,
        ])->assertSessionHasErrors('bukti_pembayaran');

        $fileTerlaluBesar = UploadedFile::fake()->create('besar.pdf', 2500, 'application/pdf');
        $this->actingAs($this->pengunjung)->post("/bayar/tiket/{$this->pembelianTiket->id}", [
            'metode' => 'transfer_bank',
            'bukti_pembayaran' => $fileTerlaluBesar,
        ])->assertSessionHasErrors('bukti_pembayaran');

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_kasir_can_record_direct_cash_payment_without_proof_and_auto_verify(): void
    {
        $response = $this->actingAs($this->kasir)->post('/pembayaran/tunai', [
            'payable_key' => 'tiket:'.$this->pembelianTiket->id,
            'catatan' => 'Tunai lunas di loket 1.',
        ]);

        $pembayaran = Pembayaran::first();
        $this->assertNotNull($pembayaran);
        $this->assertEquals('tunai', $pembayaran->metode);
        $this->assertNull($pembayaran->bukti_pembayaran);
        $this->assertEquals('diverifikasi', $pembayaran->status);
        $this->assertEquals($this->kasir->id, $pembayaran->diverifikasi_oleh);
        $this->assertEquals('terverifikasi', $this->pembelianTiket->fresh()->status);
        $response->assertRedirect(route('pembayaran.show', $pembayaran));
    }

    public function test_owner_is_strictly_read_only_and_only_admin_can_delete_payment(): void
    {
        Storage::fake(PembayaranService::STORAGE_DISK);

        $path = UploadedFile::fake()->image('bukti.jpg')->store(PembayaranService::STORAGE_FOLDER, PembayaranService::STORAGE_DISK);
        $pembayaran = $this->pembelianTiket->pembayarans()->create([
            'metode' => 'transfer_bank',
            'jumlah' => 40000,
            'tanggal_bayar' => now(),
            'bukti_pembayaran' => $path,
            'status' => 'menunggu',
        ]);

        // Owner hanya boleh melihat daftar, detail, dan pratinjau bukti
        $index = $this->actingAs($this->owner)->get('/pembayaran');
        $index->assertStatus(200);
        $index->assertSee('Mode Lihat Saja (Read-Only)');
        $index->assertDontSee('Catat Pembayaran Tunai');

        $this->actingAs($this->owner)->get("/pembayaran/{$pembayaran->id}")->assertStatus(200);
        $this->actingAs($this->owner)->get("/pembayaran/{$pembayaran->id}/bukti")->assertStatus(200);

        // Owner diblokir 403 pada semua aksi mutasi
        $this->actingAs($this->owner)->get('/pembayaran/tunai')->assertStatus(403);
        $this->actingAs($this->owner)->post('/pembayaran/tunai', ['payable_key' => 'tiket:'.$this->pembelianTiket->id])->assertStatus(403);
        $this->actingAs($this->owner)->patch("/pembayaran/{$pembayaran->id}/verifikasi")->assertStatus(403);
        $this->actingAs($this->owner)->patch("/pembayaran/{$pembayaran->id}/tolak", ['catatan' => 'Tidak sah'])->assertStatus(403);
        $this->actingAs($this->owner)->delete("/pembayaran/{$pembayaran->id}")->assertStatus(403);

        // Kasir tidak boleh menghapus pembayaran
        $this->actingAs($this->kasir)->delete("/pembayaran/{$pembayaran->id}")->assertStatus(403);

        // Pengunjung lain tidak boleh mengakses halaman bayar milik Budi
        $this->actingAs($this->pengunjungLain)->get("/bayar/tiket/{$this->pembelianTiket->id}")->assertStatus(403);
        $this->actingAs($this->pengunjung)->get('/pembayaran')->assertStatus(403);

        // Admin boleh menghapus pembayaran beserta file buktinya
        $this->actingAs($this->admin)->delete("/pembayaran/{$pembayaran->id}")->assertRedirect(route('pembayaran.index'));
        $this->assertDatabaseMissing('pembayaran', ['id' => $pembayaran->id]);
        Storage::disk(PembayaranService::STORAGE_DISK)->assertMissing($path);
    }
}
