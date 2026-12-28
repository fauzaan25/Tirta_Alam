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

class StatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kasir;
    private User $owner;
    private User $pengunjung;
    private Tiket $tiketMaster;
    private FasilitasSewa $fasilitas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung']);

        $this->tiketMaster = Tiket::create([
            'nama_tiket' => 'Tiket Masuk Uji',
            'harga' => 20000,
            'keterangan' => 'Tiket untuk pengujian transisi status',
            'aktif' => true,
        ]);

        $this->fasilitas = FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Uji Transisi',
            'fasilitas' => 'Kursi, meja, sound system',
            'harga' => 150000,
            'status_ketersediaan' => 'tersedia',
        ]);
    }

    private function buatTiket(string $status): PembelianTiket
    {
        return PembelianTiket::create([
            'kode_tiket' => PembelianTiket::generateKodeTiket(),
            'user_id' => $this->pengunjung->id,
            'nama_pembeli' => $this->pengunjung->nama,
            'tiket_id' => $this->tiketMaster->id,
            'jumlah' => 2,
            'total_harga' => 40000,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'sumber' => 'online',
            'status' => $status,
            'dibuat_oleh' => $this->pengunjung->id,
        ]);
    }

    private function buatSewa(string $status): Penyewaan
    {
        $mulai = now()->addDays(3)->toDateString();
        $selesai = now()->addDays(4)->toDateString();

        return Penyewaan::create([
            'kode_sewa' => Penyewaan::generateKodeSewa(),
            'user_id' => $this->pengunjung->id,
            'fasilitas_sewa_id' => $this->fasilitas->id,
            'nama_penyewa' => $this->pengunjung->nama,
            'no_telepon' => '081234567890',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'total_harga' => 300000,
            'sumber' => 'online',
            'status' => $status,
            'dibuat_oleh' => $this->pengunjung->id,
        ]);
    }

    public function test_status_transition_maps_match_specification(): void
    {
        $this->assertSame([
            'menunggu' => ['dibatalkan'],
            'terverifikasi' => ['selesai', 'dibatalkan'],
            'selesai' => [],
            'dibatalkan' => [],
        ], PembelianTiket::STATUS_TRANSITIONS);

        $this->assertSame([
            'menunggu' => ['dibatalkan'],
            'terkonfirmasi' => ['selesai', 'dibatalkan'],
            'selesai' => [],
            'dibatalkan' => [],
        ], Penyewaan::STATUS_TRANSITIONS);
    }

    public function test_disallowed_tiket_transitions_are_rejected_with_error_flash_and_unchanged_status(): void
    {
        $kasus = [
            ['menunggu', 'terverifikasi'],
            ['menunggu', 'selesai'],
            ['menunggu', 'menunggu'],
            ['terverifikasi', 'menunggu'],
            ['terverifikasi', 'terverifikasi'],
            ['selesai', 'menunggu'],
            ['selesai', 'terverifikasi'],
            ['selesai', 'dibatalkan'],
            ['dibatalkan', 'menunggu'],
            ['dibatalkan', 'terverifikasi'],
            ['dibatalkan', 'selesai'],
        ];

        foreach ($kasus as [$dari, $ke]) {
            $transaksi = $this->buatTiket($dari);

            $response = $this->actingAs($this->admin)->patch(
                route('pembelian-tiket.update-status', $transaksi),
                ['status' => $ke]
            );

            $response->assertRedirect();
            $response->assertSessionHas('error');
            $response->assertSessionHasErrors('status');
            $this->assertSame($dari, $transaksi->fresh()->status, "Transisi tiket {$dari} -> {$ke} seharusnya ditolak.");
        }
    }

    public function test_allowed_tiket_transitions_succeed_for_admin_and_kasir(): void
    {
        $t1 = $this->buatTiket('menunggu');
        $this->actingAs($this->kasir)
            ->patch(route('pembelian-tiket.update-status', $t1), ['status' => 'dibatalkan'])
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $t1->fresh()->status);

        $t2 = $this->buatTiket('terverifikasi');
        $this->actingAs($this->admin)
            ->patch(route('pembelian-tiket.update-status', $t2), ['status' => 'selesai'])
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();
        $this->assertSame('selesai', $t2->fresh()->status);

        $t3 = $this->buatTiket('terverifikasi');
        $this->actingAs($this->kasir)
            ->patch(route('pembelian-tiket.update-status', $t3), ['status' => 'dibatalkan'])
            ->assertSessionHas('success');
        $this->assertSame('dibatalkan', $t3->fresh()->status);
    }

    public function test_disallowed_sewa_transitions_are_rejected_and_allowed_ones_succeed(): void
    {
        $kasusDitolak = [
            ['menunggu', 'terkonfirmasi'],
            ['menunggu', 'selesai'],
            ['menunggu', 'menunggu'],
            ['terkonfirmasi', 'menunggu'],
            ['selesai', 'menunggu'],
            ['selesai', 'terkonfirmasi'],
            ['dibatalkan', 'terkonfirmasi'],
            ['dibatalkan', 'menunggu'],
        ];

        foreach ($kasusDitolak as [$dari, $ke]) {
            $sewa = $this->buatSewa($dari);

            $this->actingAs($this->kasir)
                ->patch(route('penyewaan.update-status', $sewa), ['status' => $ke])
                ->assertSessionHas('error')
                ->assertSessionHasErrors('status');

            $this->assertSame($dari, $sewa->fresh()->status, "Transisi sewa {$dari} -> {$ke} seharusnya ditolak.");
        }

        $s1 = $this->buatSewa('menunggu');
        $this->actingAs($this->kasir)
            ->patch(route('penyewaan.update-status', $s1), ['status' => 'dibatalkan'])
            ->assertSessionHas('success');
        $this->assertSame('dibatalkan', $s1->fresh()->status);

        $s2 = $this->buatSewa('terkonfirmasi');
        $this->actingAs($this->admin)
            ->patch(route('penyewaan.update-status', $s2), ['status' => 'selesai'])
            ->assertSessionHas('success');
        $this->assertSame('selesai', $s2->fresh()->status);

        $s3 = $this->buatSewa('terkonfirmasi');
        $this->actingAs($this->kasir)
            ->patch(route('penyewaan.update-status', $s3), ['status' => 'dibatalkan'])
            ->assertSessionHas('success');
        $this->assertSame('dibatalkan', $s3->fresh()->status);
    }

    public function test_verified_status_only_reached_via_payment_verification_service(): void
    {
        $tiket = $this->buatTiket('menunggu');
        $bayarTiket = Pembayaran::create([
            'payable_type' => $tiket->getMorphClass(),
            'payable_id' => $tiket->id,
            'metode' => 'transfer_bank',
            'jumlah' => $tiket->total_harga,
            'tanggal_bayar' => now(),
            'status' => 'menunggu',
        ]);

        // Meskipun sudah ada bukti pembayaran menunggu, status manual ke terverifikasi tetap ditolak
        $this->actingAs($this->kasir)
            ->patch(route('pembelian-tiket.update-status', $tiket), ['status' => 'terverifikasi'])
            ->assertSessionHas('error');
        $this->assertSame('menunggu', $tiket->fresh()->status);

        // Verifikasi melalui menu pembayaran mengubah status transaksi menjadi terverifikasi
        $this->actingAs($this->kasir)
            ->patch(route('pembayaran.verifikasi', $bayarTiket), ['catatan' => 'Bukti sesuai'])
            ->assertSessionHas('success');

        $this->assertSame('terverifikasi', $tiket->fresh()->status);
        $this->assertSame('diverifikasi', $bayarTiket->fresh()->status);

        // Alur sewa: pembayaran diverifikasi -> terkonfirmasi
        $sewa = $this->buatSewa('menunggu');
        $bayarSewa = Pembayaran::create([
            'payable_type' => $sewa->getMorphClass(),
            'payable_id' => $sewa->id,
            'metode' => 'qris',
            'jumlah' => $sewa->total_harga,
            'tanggal_bayar' => now(),
            'status' => 'menunggu',
        ]);

        $this->actingAs($this->kasir)
            ->patch(route('pembayaran.verifikasi', $bayarSewa), [])
            ->assertSessionHas('success');

        $this->assertSame('terkonfirmasi', $sewa->fresh()->status);
    }

    public function test_show_status_dropdown_only_lists_current_and_allowed_statuses(): void
    {
        $menunggu = $this->buatTiket('menunggu');
        $response = $this->actingAs($this->kasir)->get(route('pembelian-tiket.show', $menunggu));
        $response->assertOk();
        $this->assertSame(['menunggu', 'dibatalkan'], array_keys($response->viewData('statusList')));

        $terverifikasi = $this->buatTiket('terverifikasi');
        $response = $this->actingAs($this->admin)->get(route('pembelian-tiket.show', $terverifikasi));
        $this->assertSame(['terverifikasi', 'selesai', 'dibatalkan'], array_keys($response->viewData('statusList')));

        $selesai = $this->buatTiket('selesai');
        $response = $this->actingAs($this->admin)->get(route('pembelian-tiket.show', $selesai));
        $this->assertSame(['selesai'], array_keys($response->viewData('statusList')));
        $response->assertDontSee('action="' . route('pembelian-tiket.update-status', $selesai) . '"', false);

        $sewaTerkonfirmasi = $this->buatSewa('terkonfirmasi');
        $response = $this->actingAs($this->admin)->get(route('penyewaan.show', $sewaTerkonfirmasi));
        $this->assertSame(['terkonfirmasi', 'selesai', 'dibatalkan'], array_keys($response->viewData('statusList')));

        $sewaBatal = $this->buatSewa('dibatalkan');
        $response = $this->actingAs($this->kasir)->get(route('penyewaan.show', $sewaBatal));
        $this->assertSame(['dibatalkan'], array_keys($response->viewData('statusList')));
        $response->assertDontSee('action="' . route('penyewaan.update-status', $sewaBatal) . '"', false);
    }

    public function test_index_pages_do_not_render_inline_quick_verify_forms(): void
    {
        $tiket = $this->buatTiket('menunggu');
        $sewa = $this->buatSewa('menunggu');

        $this->actingAs($this->kasir)
            ->get(route('pembelian-tiket.index'))
            ->assertOk()
            ->assertDontSee('action="' . route('pembelian-tiket.update-status', $tiket) . '"', false);

        $this->actingAs($this->kasir)
            ->get(route('penyewaan.index'))
            ->assertOk()
            ->assertDontSee('action="' . route('penyewaan.update-status', $sewa) . '"', false);
    }

    public function test_owner_and_pengunjung_cannot_update_status_and_invalid_enum_is_rejected(): void
    {
        $tiket = $this->buatTiket('menunggu');
        $sewa = $this->buatSewa('menunggu');

        foreach ([$this->owner, $this->pengunjung] as $nonPetugas) {
            $this->actingAs($nonPetugas)
                ->patch(route('pembelian-tiket.update-status', $tiket), ['status' => 'dibatalkan'])
                ->assertForbidden();
            $this->actingAs($nonPetugas)
                ->patch(route('penyewaan.update-status', $sewa), ['status' => 'dibatalkan'])
                ->assertForbidden();
        }

        $this->actingAs($this->admin)
            ->patch(route('pembelian-tiket.update-status', $tiket), ['status' => 'status_tidak_valid'])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin)
            ->patch(route('penyewaan.update-status', $sewa), ['status' => 'batal'])
            ->assertSessionHasErrors('status');

        $this->assertSame('menunggu', $tiket->fresh()->status);
        $this->assertSame('menunggu', $sewa->fresh()->status);
    }
}
