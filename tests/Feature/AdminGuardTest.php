<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\UserController;
use App\Models\FasilitasSewa;
use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\Tiket;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin1;
    private User $admin2;
    private User $owner;
    private User $kasir;
    private User $pengunjung;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin1 = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Satu']);
        $this->admin2 = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Dua']);
        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung']);
    }

    private function payloadUser(User $user, array $tambahan = []): array
    {
        return array_merge([
            'nama' => $user->nama,
            'email' => $user->email,
            'no_telepon' => $user->no_telepon ?? '081234567890',
            'role' => $user->role,
        ], $tambahan);
    }

    public function test_admin_cannot_change_own_role_even_when_other_admins_exist(): void
    {
        $response = $this->actingAs($this->admin1)->put(
            route('users.update', $this->admin1),
            $this->payloadUser($this->admin1, ['role' => Role::Kasir->value])
        );

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('error');
        $this->assertSame('admin', $this->admin1->fresh()->role);
    }

    public function test_last_admin_cannot_be_demoted_or_deleted(): void
    {
        $this->admin2->delete(); // sisakan admin1 sebagai admin terakhir

        $this->assertTrue($this->admin1->fresh()->isLastAdmin());

        // Penurunan role admin terakhir (meski via diri sendiri) ditolak
        $this->actingAs($this->admin1)
            ->put(route('users.update', $this->admin1), $this->payloadUser($this->admin1, ['role' => Role::Owner->value]))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertSame('admin', $this->admin1->fresh()->role);

        // Penghapusan admin terakhir oleh non-admin pun dihentikan oleh guard isLastAdmin di controller
        // (memanggil method controller secara langsung untuk mengisolasi cabang isLastAdmin dari cabang self-delete).
        $this->actingAs($this->kasir);
        $response = app(UserController::class)->destroy($this->admin1->fresh());
        $this->assertSame(route('users.index'), $response->getTargetUrl());
        $this->assertNotNull($response->getSession()->get('error'));
        $this->assertDatabaseHas('user', ['id' => $this->admin1->id, 'role' => 'admin']);

        // Policy delete juga menolak menghapus admin terakhir
        $this->assertFalse($this->kasir->can('delete', $this->admin1));

        // Sementara jika masih ada 2 admin, sesama admin lain boleh diubah rolenya / dihapus
        $adminLain = User::factory()->create(['role' => 'admin']);
        $this->assertFalse($this->admin1->fresh()->isLastAdmin());

        $this->actingAs($this->admin1)
            ->put(route('users.update', $adminLain), $this->payloadUser($adminLain, ['role' => Role::Kasir->value]))
            ->assertSessionHas('success');
        $this->assertSame('kasir', $adminLain->fresh()->role);
    }

    public function test_admin_cannot_delete_self_and_policy_matches_controller(): void
    {
        // Ada 2 admin, tetap tidak boleh menghapus diri sendiri
        $this->assertFalse($this->admin1->can('delete', $this->admin1));

        $this->actingAs($this->admin1)
            ->delete(route('users.destroy', $this->admin1))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('user', ['id' => $this->admin1->id]);

        // Penghapusan akun sendiri lewat profil juga diblokir untuk admin
        $this->actingAs($this->admin1)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHas('error');
        $this->assertDatabaseHas('user', ['id' => $this->admin1->id]);

        // Admin lain (bukan diri sendiri, bukan admin terakhir) boleh dihapus dan policy mengizinkan
        $this->assertTrue($this->admin1->can('delete', $this->admin2));
        $this->actingAs($this->admin1)
            ->delete(route('users.destroy', $this->admin2))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('user', ['id' => $this->admin2->id]);
    }

    public function test_owner_and_kasir_cannot_update_or_delete_users_via_admin_routes(): void
    {
        $target = User::factory()->create(['role' => 'pengunjung']);

        $this->actingAs($this->owner)
            ->put(route('users.update', $target), $this->payloadUser($target, ['role' => 'kasir']))
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->delete(route('users.destroy', $target))
            ->assertForbidden();

        $this->assertSame('pengunjung', $target->fresh()->role);
    }

    public function test_password_strength_and_role_rules_enforced_on_user_requests_profile_and_password_update(): void
    {
        // StoreUserRequest: password lemah ditolak (kurang huruf besar / angka)
        foreach (['alllowercase1', 'ALLUPPERCASE1', 'NoNumberHere', 'Sht1'] as $lemah) {
            $this->actingAs($this->admin1)->post(route('users.store'), [
                'nama' => 'User Baru',
                'email' => 'baru.' . md5($lemah) . '@example.com',
                'no_telepon' => '081200011122',
                'role' => 'kasir',
                'password' => $lemah,
                'password_confirmation' => $lemah,
            ])->assertSessionHasErrors('password');
        }

        // Role di luar App\Enums\Role ditolak
        $this->actingAs($this->admin1)->post(route('users.store'), [
            'nama' => 'User Super',
            'email' => 'super@example.com',
            'no_telepon' => '081200011122',
            'role' => 'superadmin',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('role');

        // Password kuat diterima
        $this->actingAs($this->admin1)->post(route('users.store'), [
            'nama' => 'Kasir Baru',
            'email' => 'kasirbaru@example.com',
            'no_telepon' => '081200011122',
            'role' => 'kasir',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertTrue(Hash::check('Password123', User::where('email', 'kasirbaru@example.com')->sole()->password));

        // UpdateUserRequest juga memvalidasi password baru bila diisi
        $target = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($this->admin1)->put(
            route('users.update', $target),
            $this->payloadUser($target, ['password' => 'lowercaseonly', 'password_confirmation' => 'lowercaseonly'])
        )->assertSessionHasErrors('password');

        // ProfileUpdateRequest mengabaikan penyuntikan role & password
        $passwordSebelum = $this->pengunjung->password;
        $this->actingAs($this->pengunjung)->patch(route('profile.update'), [
            'nama' => 'Nama Profil Baru',
            'email' => $this->pengunjung->email,
            'role' => 'admin',
            'password' => 'Secret123',
        ])->assertSessionHasNoErrors();

        $pengunjungSegar = $this->pengunjung->fresh();
        $this->assertSame('pengunjung', $pengunjungSegar->role);
        $this->assertSame('Nama Profil Baru', $pengunjungSegar->nama);
        $this->assertSame($passwordSebelum, $pengunjungSegar->password);

        // Password update endpoint menolak password lemah sesuai Password::defaults()
        $this->actingAs($this->pengunjung)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'tanpaangka',
            'password_confirmation' => 'tanpaangka',
        ])->assertSessionHasErrorsIn('updatePassword', ['password']);

        $this->actingAs($this->pengunjung)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Secret123', $this->pengunjung->fresh()->password));

        // Pastikan enum Role mencerminkan nilai role yang dikenal aplikasi
        $this->assertSame(['admin', 'owner', 'kasir', 'pengunjung'], Role::values());
    }

    public function test_deleting_tiket_and_sewa_transactions_cleans_up_related_payments_and_bukti_files(): void
    {
        Storage::fake(PembayaranService::STORAGE_DISK);

        $tiketMaster = Tiket::create(['nama_tiket' => 'Tiket Hapus', 'harga' => 20000, 'aktif' => true]);
        $fasilitas = FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Hapus',
            'fasilitas' => 'Lengkap',
            'harga' => 100000,
            'status_ketersediaan' => 'tersedia',
        ]);

        $tiket = PembelianTiket::create([
            'kode_tiket' => 'TA-DEL-001',
            'user_id' => $this->pengunjung->id,
            'nama_pembeli' => 'Pembeli Hapus',
            'tiket_id' => $tiketMaster->id,
            'jumlah' => 1,
            'total_harga' => 20000,
            'tanggal_kunjungan' => now()->toDateString(),
            'sumber' => 'online',
            'status' => 'terverifikasi',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        $sewa = Penyewaan::create([
            'kode_sewa' => 'SWA-DEL-001',
            'user_id' => $this->pengunjung->id,
            'fasilitas_sewa_id' => $fasilitas->id,
            'nama_penyewa' => 'Penyewa Hapus',
            'no_telepon' => '081234567890',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'total_harga' => 100000,
            'sumber' => 'online',
            'status' => 'terkonfirmasi',
            'dibuat_oleh' => $this->pengunjung->id,
        ]);

        // File bukti disimpan di fake storage
        Storage::disk('local')->put('bukti-pembayaran/tiket-1.jpg', 'konten1');
        Storage::disk('local')->put('bukti-pembayaran/tiket-2.jpg', 'konten2');
        Storage::disk('local')->put('bukti-pembayaran/sewa-1.jpg', 'konten3');

        // Kombinasikan alias morph dan FQCN lama untuk memastikan keduanya ikut terhapus
        Pembayaran::create([
            'payable_type' => 'tiket',
            'payable_id' => $tiket->id,
            'metode' => 'tunai',
            'jumlah' => 20000,
            'tanggal_bayar' => now(),
            'bukti_pembayaran' => 'bukti-pembayaran/tiket-1.jpg',
            'status' => 'diverifikasi',
        ]);
        Pembayaran::create([
            'payable_type' => PembelianTiket::class, // FQCN lama
            'payable_id' => $tiket->id,
            'metode' => 'transfer_bank',
            'jumlah' => 20000,
            'tanggal_bayar' => now(),
            'bukti_pembayaran' => 'bukti-pembayaran/tiket-2.jpg',
            'status' => 'ditolak',
        ]);
        Pembayaran::create([
            'payable_type' => Penyewaan::class, // FQCN lama
            'payable_id' => $sewa->id,
            'metode' => 'qris',
            'jumlah' => 100000,
            'tanggal_bayar' => now(),
            'bukti_pembayaran' => 'bukti-pembayaran/sewa-1.jpg',
            'status' => 'diverifikasi',
        ]);

        // Kasir tidak boleh menghapus transaksi (403)
        $this->actingAs($this->kasir)->delete(route('pembelian-tiket.destroy', $tiket))->assertForbidden();
        $this->assertSame(3, Pembayaran::count());

        // Admin menghapus transaksi tiket -> pembayaran terkait & file ikut terhapus
        $this->actingAs($this->admin1)->delete(route('pembelian-tiket.destroy', $tiket))
            ->assertRedirect(route('pembelian-tiket.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pembelian_tiket', ['id' => $tiket->id]);
        $this->assertSame(1, Pembayaran::count()); // hanya milik sewa yang tersisa
        Storage::disk('local')->assertMissing('bukti-pembayaran/tiket-1.jpg');
        Storage::disk('local')->assertMissing('bukti-pembayaran/tiket-2.jpg');
        Storage::disk('local')->assertExists('bukti-pembayaran/sewa-1.jpg');

        // Admin menghapus transaksi sewa -> pembayaran sewa & file ikut terhapus
        $this->actingAs($this->admin1)->delete(route('penyewaan.destroy', $sewa))
            ->assertRedirect(route('penyewaan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('penyewaan', ['id' => $sewa->id]);
        $this->assertSame(0, Pembayaran::count());
        Storage::disk('local')->assertMissing('bukti-pembayaran/sewa-1.jpg');
    }

    public function test_verified_payment_cannot_be_deleted_standalone_but_pending_and_rejected_can(): void
    {
        Storage::fake(PembayaranService::STORAGE_DISK);

        $tiketMaster = Tiket::create(['nama_tiket' => 'Tiket Bayar', 'harga' => 20000, 'aktif' => true]);

        $buatPembayaran = function (string $status, string $namaFile, string $kode) use ($tiketMaster): array {
            $tiket = PembelianTiket::create([
                'kode_tiket' => $kode,
                'user_id' => null,
                'nama_pembeli' => 'Pelanggan ' . $kode,
                'tiket_id' => $tiketMaster->id,
                'jumlah' => 1,
                'total_harga' => 20000,
                'tanggal_kunjungan' => now()->toDateString(),
                'sumber' => 'loket',
                'status' => $status === 'diverifikasi' ? 'terverifikasi' : 'menunggu',
                'dibuat_oleh' => $this->kasir->id,
            ]);

            $path = 'bukti-pembayaran/' . $namaFile;
            Storage::disk('local')->put($path, 'isi-' . $namaFile);

            $bayar = Pembayaran::create([
                'payable_type' => $tiket->getMorphClass(),
                'payable_id' => $tiket->id,
                'metode' => 'tunai',
                'jumlah' => 20000,
                'tanggal_bayar' => now(),
                'bukti_pembayaran' => $path,
                'status' => $status,
            ]);

            return [$tiket, $bayar, $path];
        };

        [$tiketVerified, $verified, $pathVerified] = $buatPembayaran('diverifikasi', 'verified.jpg', 'TA-VER-001');
        [$tiketMenunggu, $menunggu, $pathMenunggu] = $buatPembayaran('menunggu', 'pending.jpg', 'TA-PND-001');
        [$tiketDitolak, $ditolak, $pathDitolak] = $buatPembayaran('ditolak', 'rejected.jpg', 'TA-REJ-001');

        $urlHapusVerified = route('pembayaran.destroy', $verified);

        // Tombol/form hapus tidak dirender untuk pembayaran diverifikasi
        $this->actingAs($this->admin1)->get(route('pembayaran.index'))
            ->assertOk()
            ->assertDontSee('action="' . $urlHapusVerified . '"', false)
            ->assertSee('action="' . route('pembayaran.destroy', $menunggu) . '"', false)
            ->assertSee('action="' . route('pembayaran.destroy', $ditolak) . '"', false);

        $this->actingAs($this->admin1)->get(route('pembayaran.show', $verified))
            ->assertOk()
            ->assertDontSee('action="' . $urlHapusVerified . '"', false)
            ->assertSee('tidak dapat dihapus secara mandiri');

        $this->actingAs($this->admin1)->get(route('pembayaran.show', $menunggu))
            ->assertOk()
            ->assertSee('action="' . route('pembayaran.destroy', $menunggu) . '"', false);

        // Policy menolak delete pada pembayaran diverifikasi, mengizinkan admin untuk menunggu/ditolak
        $this->assertFalse($this->admin1->can('delete', $verified));
        $this->assertTrue($this->admin1->can('delete', $menunggu));
        $this->assertTrue($this->admin1->can('delete', $ditolak));
        $this->assertFalse($this->owner->can('delete', $menunggu));
        $this->assertFalse($this->kasir->can('delete', $menunggu));

        // Owner & Kasir diperoleh 403 bila memaksa hapus pembayaran menunggu
        $this->actingAs($this->owner)->delete(route('pembayaran.destroy', $menunggu))->assertForbidden();
        $this->actingAs($this->kasir)->delete(route('pembayaran.destroy', $menunggu))->assertForbidden();

        // Admin mencoba menghapus pembayaran diverifikasi -> redirect error, data & file tetap utuh
        $this->actingAs($this->admin1)
            ->delete(route('pembayaran.destroy', $verified))
            ->assertRedirect(route('pembayaran.index'))
            ->assertSessionHas('error')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pembayaran', ['id' => $verified->id, 'status' => 'diverifikasi']);
        Storage::disk('local')->assertExists($pathVerified);

        // Admin boleh menghapus pembayaran menunggu & ditolak beserta file buktinya
        $this->actingAs($this->admin1)->delete(route('pembayaran.destroy', $menunggu))
            ->assertRedirect(route('pembayaran.index'))
            ->assertSessionHas('success');
        $this->actingAs($this->admin1)->delete(route('pembayaran.destroy', $ditolak))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pembayaran', ['id' => $menunggu->id]);
        $this->assertDatabaseMissing('pembayaran', ['id' => $ditolak->id]);
        Storage::disk('local')->assertMissing($pathMenunggu);
        Storage::disk('local')->assertMissing($pathDitolak);

        // Menghapus pembayaran menunggu/ditolak tidak menghapus transaksi induknya
        $this->assertDatabaseHas('pembelian_tiket', ['id' => $tiketMenunggu->id]);
        $this->assertDatabaseHas('pembelian_tiket', ['id' => $tiketDitolak->id]);
    }

    public function test_morph_map_aliases_are_used_for_new_rows_while_legacy_fqcn_rows_still_work(): void
    {
        $this->assertSame('tiket', (new PembelianTiket)->getMorphClass());
        $this->assertSame('sewa', (new Penyewaan)->getMorphClass());

        $tiketMaster = Tiket::create(['nama_tiket' => 'Tiket Morph', 'harga' => 15000, 'aktif' => true]);
        $fasilitas = FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Morph',
            'fasilitas' => 'Standar',
            'harga' => 50000,
            'status_ketersediaan' => 'tersedia',
        ]);

        $tiket = PembelianTiket::create([
            'kode_tiket' => 'TA-MORPH-001',
            'user_id' => null,
            'nama_pembeli' => 'Budi Morf',
            'tiket_id' => $tiketMaster->id,
            'jumlah' => 2,
            'total_harga' => 30000,
            'tanggal_kunjungan' => now()->toDateString(),
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => null,
        ]);

        $sewa = Penyewaan::create([
            'kode_sewa' => 'SWA-MORPH-001',
            'user_id' => null,
            'fasilitas_sewa_id' => $fasilitas->id,
            'nama_penyewa' => 'Siti Morf',
            'no_telepon' => '081234567899',
            'tanggal_mulai' => now()->addDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'total_harga' => 50000,
            'sumber' => 'online',
            'status' => 'menunggu',
            'dibuat_oleh' => null,
        ]);

        // Relasi Eloquent menulis alias 'tiket' ke database
        $bayarAlias = $tiket->pembayarans()->create([
            'metode' => 'transfer_bank',
            'jumlah' => 30000,
            'tanggal_bayar' => now(),
            'status' => 'menunggu',
        ]);
        $this->assertSame('tiket', $bayarAlias->fresh()->getRawOriginal('payable_type'));

        $bayarSewa = $sewa->pembayarans()->create([
            'metode' => 'qris',
            'jumlah' => 50000,
            'tanggal_bayar' => now(),
            'status' => 'menunggu',
        ]);
        $this->assertSame('sewa', $bayarSewa->fresh()->getRawOriginal('payable_type'));

        // Baris lama ber-FQCN tetap dapat di-resolve tanpa ClassMorphViolationException
        $bayarFqcn = Pembayaran::create([
            'payable_type' => PembelianTiket::class,
            'payable_id' => $tiket->id,
            'metode' => 'transfer_bank',
            'jumlah' => 30000,
            'tanggal_bayar' => now(),
            'status' => 'ditolak',
        ]);

        $this->assertInstanceOf(PembelianTiket::class, $bayarFqcn->fresh()->payable);
        $this->assertSame('TA-MORPH-001', $bayarFqcn->fresh()->kode_transaksi);
        $this->assertSame('Pembelian Tiket', $bayarFqcn->jenis_transaksi);
        $this->assertSame('Pembelian Tiket', $bayarAlias->jenis_transaksi);
        $this->assertSame('Penyewaan Fasilitas', $bayarSewa->jenis_transaksi);
        $this->assertSame('Budi Morf', $bayarAlias->nama_pelanggan);

        // queryUntukPayable menjangkau keduanya (2 untuk tiket: 1 alias + 1 FQCN)
        $this->assertSame(2, Pembayaran::queryUntukPayable($tiket)->count());
        // Relasi morphMany standar tetap menulis & membaca alias morph aktif ('tiket')
        $this->assertSame([$bayarAlias->id], $tiket->fresh()->pembayarans()->pluck('pembayaran.id')->all());

        // Filter index dan pencarian pembayaran menemukan baris alias maupun FQCN
        $indexTiket = $this->actingAs($this->admin1)->get(route('pembayaran.index', ['jenis' => 'tiket']));
        $indexTiket->assertOk();
        $idsTiket = collect($indexTiket->viewData('pembayarans')->items())->pluck('id');
        $this->assertTrue($idsTiket->contains($bayarAlias->id));
        $this->assertTrue($idsTiket->contains($bayarFqcn->id));
        $this->assertFalse($idsTiket->contains($bayarSewa->id));

        $indexCari = $this->actingAs($this->admin1)->get(route('pembayaran.index', ['search' => 'MORPH-001']));
        $indexCari->assertOk();
        $this->assertCount(3, $indexCari->viewData('pembayarans')->items());
    }
}
