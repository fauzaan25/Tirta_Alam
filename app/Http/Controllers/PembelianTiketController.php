<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembelianTiket\StorePembelianTiketLoketRequest;
use App\Http\Requests\PembelianTiket\StorePembelianTiketOnlineRequest;
use App\Http\Requests\PembelianTiket\UpdateStatusPembelianTiketRequest;
use App\Models\PembelianTiket;
use App\Models\Tiket;
use App\Services\LaporanService;
use App\Services\PembayaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PembelianTiketController extends Controller
{
    /**
     * Daftar opsi status pembelian tiket beserta label Bahasa Indonesia.
     */
    private const STATUS_LIST = PembelianTiket::STATUS_LABELS;

    public function __construct(
        private readonly PembayaranService $pembayaranService
    ) {}

    // =========================================================================
    // BAGIAN 1: PENGUNJUNG (PEMBELIAN ONLINE, E-TIKET, & RIWAYAT)
    // =========================================================================

    /**
     * Menampilkan riwayat pembelian tiket milik pengunjung yang sedang login.
     * Hak akses: Khusus Pengunjung.
     */
    public function riwayatPengunjung(Request $request): View
    {
        Gate::authorize('createOnline', PembelianTiket::class);

        $query = PembelianTiket::with(['tiket', 'pembayaran'])
            ->where('user_id', Auth::id())
            ->latest();

        if ($request->filled('status') && array_key_exists($request->status, self::STATUS_LIST)) {
            $query->where('status', $request->status);
        }

        $pembelians = $query->paginate(10)->withQueryString();
        $statusList = self::STATUS_LIST;

        return view('pengunjung.tiket.index', compact('pembelians', 'statusList'));
    }

    /**
     * Menampilkan form pembelian tiket online untuk pengunjung.
     * Hak akses: Khusus Pengunjung.
     */
    public function createOnline(Request $request): View
    {
        Gate::authorize('createOnline', PembelianTiket::class);

        $tikets = Tiket::aktif()->orderBy('harga')->get();
        $selectedTiketId = $request->query('tiket_id');

        return view('pengunjung.tiket.create', compact('tikets', 'selectedTiketId'));
    }

    /**
     * Memproses penyimpanan pembelian tiket online pengunjung.
     * Tiket gratis (Rp0) langsung berstatus "terverifikasi"; tiket berbayar "menunggu".
     * Hak akses: Khusus Pengunjung.
     */
    public function storeOnline(StorePembelianTiketOnlineRequest $request): RedirectResponse
    {
        Gate::authorize('createOnline', PembelianTiket::class);

        $validated = $request->validated();
        $tiket = Tiket::aktif()->findOrFail($validated['tiket_id']);
        $user = Auth::user();

        if ($user->jumlahBookingMenunggu() >= $user::MAKS_BOOKING_MENUNGGU) {
            return back()
                ->withInput()
                ->withErrors(['jumlah' => 'Batas maksimal ' . $user::MAKS_BOOKING_MENUNGGU . ' pesanan berstatus menunggu telah tercapai. Selesaikan atau batalkan pesanan sebelumnya terlebih dahulu.'])
                ->with('error', 'Anda masih memiliki ' . $user::MAKS_BOOKING_MENUNGGU . ' pesanan (tiket/penyewaan) berstatus menunggu. Selesaikan pembayaran atau batalkan pesanan sebelumnya.');
        }

        // Hitung total harga di sisi server agar aman dari manipulasi client
        $totalHarga = (float) $tiket->harga * (int) $validated['jumlah'];
        $gratis = $totalHarga <= 0;

        $pembelian = PembelianTiket::buatDenganKodeUnik(fn () => DB::transaction(fn () => PembelianTiket::create([
            'kode_tiket' => PembelianTiket::generateKodeTiket(),
            'user_id' => $user->id,
            'nama_pembeli' => $user->nama,
            'tiket_id' => $tiket->id,
            'jumlah' => (int) $validated['jumlah'],
            'total_harga' => $totalHarga,
            'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
            'sumber' => 'online',
            'status' => $gratis ? 'terverifikasi' : 'menunggu',
            'dibuat_oleh' => $user->id,
        ])));

        if ($gratis) {
            return redirect()
                ->route('pembelian-tiket.pengunjung.show', $pembelian)
                ->with('success', 'Pemesanan tiket gratis berhasil dengan kode ' . $pembelian->kode_tiket . ' dan langsung terverifikasi (lunas).');
        }

        return redirect()
            ->route('pembelian-tiket.pengunjung.show', $pembelian)
            ->with('success', 'Pemesanan tiket berhasil dibuat dengan kode ' . $pembelian->kode_tiket . '. Status saat ini: Menunggu.');
    }

    /**
     * Menampilkan halaman detail e-tiket milik pengunjung.
     * Hak akses: Khusus pemilik tiket (dicek oleh Policy).
     */
    public function showPengunjung(PembelianTiket $pembelianTiket): View
    {
        Gate::authorize('view', $pembelianTiket);

        $pembelianTiket->load(['tiket', 'user', 'pembayaran']);

        return view('pengunjung.tiket.show', compact('pembelianTiket'));
    }

    // =========================================================================
    // BAGIAN 2: OPERASIONAL DASHBOARD (ADMIN, KASIR, & OWNER)
    // =========================================================================

    /**
     * Menampilkan daftar seluruh pembelian tiket (online & loket) dengan filter status dan tanggal.
     * Hak akses: Admin (kelola + hapus), Kasir (kelola + loket), Owner (hanya melihat).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PembelianTiket::class);

        $query = PembelianTiket::with(['tiket', 'user', 'petugasKasir'])->latest();

        // Pencarian berdasarkan kode tiket atau nama pembeli (escape wildcard LIKE)
        if ($request->filled('search')) {
            [$pattern, $escape] = self::polaLikeAman(trim($request->search));
            $query->where(function ($q) use ($pattern, $escape) {
                $q->whereRaw("kode_tiket LIKE ? ESCAPE '{$escape}'", [$pattern])
                  ->orWhereRaw("nama_pembeli LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        // Filter berdasarkan status pembelian
        if ($request->filled('status') && array_key_exists($request->status, self::STATUS_LIST)) {
            $query->where('status', $request->status);
        }

        // Filter berdasarkan sumber transaksi (online / loket)
        if ($request->filled('sumber') && in_array($request->sumber, ['online', 'loket'], true)) {
            $query->where('sumber', $request->sumber);
        }

        // Filter berdasarkan tanggal kunjungan (tunggal atau rentang)
        if ($request->filled('tanggal_mulai') && $request->filled('tanggal_selesai')) {
            $query->periode($request->tanggal_mulai, $request->tanggal_selesai);
        } elseif ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_kunjungan', '>=', $request->tanggal_mulai);
        } elseif ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal_kunjungan', '<=', $request->tanggal_selesai);
        }

        // Hitung ringkasan sesuai filter aktif (sebelum paginasi)
        $ringkasan = [
            'total_transaksi' => (clone $query)->count(),
            'total_pengunjung' => (int) (clone $query)->where('status', '!=', 'dibatalkan')->sum('jumlah'),
            'total_pendapatan' => (float) (clone $query)->whereIn('status', LaporanService::STATUS_TIKET_PENDAPATAN)->sum('total_harga'),
        ];

        $pembelians = $query->paginate(12)->withQueryString();
        $statusList = self::STATUS_LIST;

        return view('pembelian-tiket.index', compact('pembelians', 'statusList', 'ringkasan'));
    }

    /**
     * Menampilkan form input transaksi tiket loket (walk-in tanpa akun pengunjung).
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function createLoket(): View
    {
        Gate::authorize('createLoket', PembelianTiket::class);

        $tikets = Tiket::aktif()->orderBy('harga')->get();

        return view('pembelian-tiket.create-loket', compact('tikets'));
    }

    /**
     * Menyimpan transaksi pembelian tiket langsung di loket (walk-in).
     * Transaksi dibuat berstatus "menunggu" lalu dicatat pembayaran tunainya secara
     * atomik sehingga status menjadi "terverifikasi" dan punya baris pembayaran sah.
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function storeLoket(StorePembelianTiketLoketRequest $request): RedirectResponse
    {
        Gate::authorize('createLoket', PembelianTiket::class);

        $validated = $request->validated();
        $tiket = Tiket::aktif()->findOrFail($validated['tiket_id']);
        $petugas = Auth::user();

        $totalHarga = (float) $tiket->harga * (int) $validated['jumlah'];

        $pembelian = PembelianTiket::buatDenganKodeUnik(fn () => DB::transaction(function () use ($tiket, $validated, $totalHarga, $petugas) {
            $pembelian = PembelianTiket::create([
                'kode_tiket' => PembelianTiket::generateKodeTiket(),
                'user_id' => null, // Walk-in tanpa akun pengunjung
                'nama_pembeli' => trim($validated['nama_pembeli']),
                'tiket_id' => $tiket->id,
                'jumlah' => (int) $validated['jumlah'],
                'total_harga' => $totalHarga,
                'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
                'sumber' => 'loket',
                'status' => 'menunggu',
                'dibuat_oleh' => $petugas->id,
            ]);

            $this->pembayaranService->catatPembayaranTunai(
                $pembelian,
                $petugas,
                'Pembayaran tunai langsung di loket.'
            );

            return $pembelian;
        }));

        return redirect()
            ->route('pembelian-tiket.show', $pembelian)
            ->with('success', 'Transaksi loket berhasil dicatat dengan kode ' . $pembelian->kode_tiket . '. Struk tiket siap dicetak.');
    }

    /**
     * Menampilkan detail pembelian tiket di panel dashboard.
     * Hak akses: Admin, Kasir, dan Owner (Owner hanya lihat tanpa aksi).
     */
    public function show(PembelianTiket $pembelianTiket): View
    {
        Gate::authorize('viewAny', PembelianTiket::class);
        Gate::authorize('view', $pembelianTiket);

        $pembelianTiket->load(['tiket', 'user', 'petugasKasir']);
        $statusList = PembelianTiket::opsiStatusUntuk($pembelianTiket->status);

        return view('pembelian-tiket.show', compact('pembelianTiket', 'statusList'));
    }

    /**
     * Memperbarui status pembelian tiket sesuai peta transisi status yang diizinkan.
     * Transisi ke "terverifikasi" hanya melalui PembayaranService (bukan manual).
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function updateStatus(UpdateStatusPembelianTiketRequest $request, PembelianTiket $pembelianTiket): RedirectResponse
    {
        Gate::authorize('updateStatus', $pembelianTiket);

        $statusBaru = $request->validated()['status'];

        $hasil = DB::transaction(function () use ($pembelianTiket, $statusBaru) {
            /** @var PembelianTiket $terkunci */
            $terkunci = PembelianTiket::query()
                ->lockForUpdate()
                ->findOrFail($pembelianTiket->getKey());

            if (! PembelianTiket::transisiDiizinkan($terkunci->status, $statusBaru)) {
                return [
                    'ok' => false,
                    'dari' => $terkunci->status_label,
                ];
            }

            $terkunci->update(['status' => $statusBaru]);

            return [
                'ok' => true,
                'status_label' => $terkunci->status_label,
            ];
        });

        if (! $hasil['ok']) {
            return redirect()
                ->back()
                ->withErrors(['status' => 'Transisi status dari "' . $hasil['dari'] . '" ke "' . (self::STATUS_LIST[$statusBaru] ?? $statusBaru) . '" tidak diizinkan.'])
                ->with('error', 'Perubahan status tidak diizinkan: status "' . $hasil['dari'] . '" tidak dapat diubah menjadi "' . (self::STATUS_LIST[$statusBaru] ?? $statusBaru) . '". Verifikasi pembayaran dilakukan melalui menu Pembayaran.');
        }

        $pembelianTiket->status = $statusBaru;

        return redirect()
            ->back()
            ->with('success', 'Status tiket ' . $pembelianTiket->kode_tiket . ' berhasil diubah menjadi "' . $hasil['status_label'] . '".');
    }

    /**
     * Menampilkan halaman struk / tiket sederhana siap cetak (print-friendly).
     * Hak akses: Khusus Admin dan Kasir (Owner diblokir).
     */
    public function cetak(PembelianTiket $pembelianTiket): View
    {
        Gate::authorize('printReceipt', $pembelianTiket);

        $pembelianTiket->load(['tiket', 'user', 'petugasKasir']);

        return view('pembelian-tiket.cetak', compact('pembelianTiket'));
    }

    /**
     * Menghapus data pembelian tiket beserta catatan pembayaran dan file buktinya.
     * Hak akses: Khusus Admin.
     */
    public function destroy(PembelianTiket $pembelianTiket): RedirectResponse
    {
        Gate::authorize('delete', $pembelianTiket);

        $kode = $pembelianTiket->kode_tiket;

        DB::transaction(function () use ($pembelianTiket) {
            $terkunci = PembelianTiket::query()
                ->lockForUpdate()
                ->findOrFail($pembelianTiket->getKey());

            $this->pembayaranService->hapusUntukTransaksi($terkunci);
            $terkunci->delete();
        });

        return redirect()
            ->route('pembelian-tiket.index')
            ->with('success', 'Data pembelian tiket ' . $kode . ' beserta pembayaran terkait berhasil dihapus.');
    }
}
