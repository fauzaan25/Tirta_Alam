<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembelianTiket\StorePembelianTiketLoketRequest;
use App\Http\Requests\PembelianTiket\StorePembelianTiketOnlineRequest;
use App\Http\Requests\PembelianTiket\UpdateStatusPembelianTiketRequest;
use App\Models\PembelianTiket;
use App\Models\Tiket;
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
    private const STATUS_LIST = [
        'menunggu' => 'Menunggu',
        'terverifikasi' => 'Terverifikasi / Lunas',
        'selesai' => 'Selesai / Terpakai',
        'dibatalkan' => 'Dibatalkan',
    ];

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
     * Menghasilkan kode tiket unik (TA-YYYYMMDD-XXXX) dengan status awal "menunggu".
     * Hak akses: Khusus Pengunjung.
     */
    public function storeOnline(StorePembelianTiketOnlineRequest $request): RedirectResponse
    {
        Gate::authorize('createOnline', PembelianTiket::class);

        $validated = $request->validated();
        $tiket = Tiket::aktif()->findOrFail($validated['tiket_id']);
        $user = Auth::user();

        // Hitung total harga di sisi server agar aman dari manipulasi client
        $totalHarga = (float) $tiket->harga * (int) $validated['jumlah'];

        $pembelian = DB::transaction(function () use ($user, $tiket, $validated, $totalHarga) {
            return PembelianTiket::create([
                'kode_tiket' => PembelianTiket::generateKodeTiket(),
                'user_id' => $user->id,
                'nama_pembeli' => $user->nama,
                'tiket_id' => $tiket->id,
                'jumlah' => (int) $validated['jumlah'],
                'total_harga' => $totalHarga,
                'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
                'sumber' => 'online',
                'status' => 'menunggu',
                'dibuat_oleh' => $user->id,
            ]);
        });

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

        // Pencarian berdasarkan kode tiket atau nama pembeli
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('kode_tiket', 'like', "%{$search}%")
                  ->orWhere('nama_pembeli', 'like', "%{$search}%");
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
            'total_pendapatan' => (float) (clone $query)->whereIn('status', ['terverifikasi', 'selesai'])->sum('total_harga'),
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
     * Sumber otomatis "loket", user_id null, status awal "terverifikasi" (dibayar langsung di loket).
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function storeLoket(StorePembelianTiketLoketRequest $request): RedirectResponse
    {
        Gate::authorize('createLoket', PembelianTiket::class);

        $validated = $request->validated();
        $tiket = Tiket::aktif()->findOrFail($validated['tiket_id']);

        $totalHarga = (float) $tiket->harga * (int) $validated['jumlah'];

        $pembelian = DB::transaction(function () use ($tiket, $validated, $totalHarga) {
            return PembelianTiket::create([
                'kode_tiket' => PembelianTiket::generateKodeTiket(),
                'user_id' => null, // Walk-in tanpa akun pengunjung
                'nama_pembeli' => trim($validated['nama_pembeli']),
                'tiket_id' => $tiket->id,
                'jumlah' => (int) $validated['jumlah'],
                'total_harga' => $totalHarga,
                'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
                'sumber' => 'loket',
                'status' => 'terverifikasi',
                'dibuat_oleh' => Auth::id(),
            ]);
        });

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
        $statusList = self::STATUS_LIST;

        return view('pembelian-tiket.show', compact('pembelianTiket', 'statusList'));
    }

    /**
     * Memverifikasi atau memperbarui status pembelian tiket.
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function updateStatus(UpdateStatusPembelianTiketRequest $request, PembelianTiket $pembelianTiket): RedirectResponse
    {
        Gate::authorize('updateStatus', $pembelianTiket);

        $statusBaru = $request->validated()['status'];
        $pembelianTiket->update(['status' => $statusBaru]);

        return redirect()
            ->back()
            ->with('success', 'Status tiket ' . $pembelianTiket->kode_tiket . ' berhasil diubah menjadi "' . $pembelianTiket->status_label . '".');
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
     * Menghapus data pembelian tiket dari database.
     * Hak akses: Khusus Admin.
     */
    public function destroy(PembelianTiket $pembelianTiket): RedirectResponse
    {
        Gate::authorize('delete', $pembelianTiket);

        $kode = $pembelianTiket->kode_tiket;
        $pembelianTiket->delete();

        return redirect()
            ->route('pembelian-tiket.index')
            ->with('success', 'Data pembelian tiket ' . $kode . ' berhasil dihapus.');
    }
}
