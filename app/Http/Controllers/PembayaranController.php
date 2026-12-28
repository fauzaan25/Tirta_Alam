<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pembayaran\StorePembayaranOnlineRequest;
use App\Http\Requests\Pembayaran\StorePembayaranTunaiRequest;
use App\Http\Requests\Pembayaran\TolakPembayaranRequest;
use App\Http\Requests\Pembayaran\VerifikasiPembayaranRequest;
use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Services\PembayaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranController extends Controller
{
    private const STATUS_LIST = [
        'menunggu' => 'Menunggu Verifikasi',
        'diverifikasi' => 'Diverifikasi',
        'ditolak' => 'Ditolak',
    ];

    private const METODE_LIST = [
        'transfer_bank' => 'Transfer Bank',
        'qris' => 'QRIS',
        'tunai' => 'Tunai (Loket)',
    ];

    public function __construct(
        private readonly PembayaranService $pembayaranService
    ) {}

    // =========================================================================
    // BAGIAN 1: PENGUNJUNG (HALAMAN BAYAR & UNGGAH BUKTI / UNGGAH ULANG)
    // =========================================================================

    /**
     * Menampilkan halaman tagihan, info rekening/QRIS dari config, dan form unggah bukti.
     * Hak akses: Khusus Pengunjung pemilik transaksi terkait.
     */
    public function createOnline(string $jenis, int $id): View|RedirectResponse
    {
        Gate::authorize('createOnline', Pembayaran::class);

        $payable = $this->resolvePayable($jenis, $id);
        $this->pastikanMilikPengunjung($payable);

        // Jika transaksi sudah tidak berstatus menunggu, kembalikan ke halaman detailnya
        if ($payable->status !== 'menunggu') {
            return $this->redirectDetailPengunjung($jenis, $payable)
                ->with('error', 'Transaksi ini tidak lagi memerlukan pembayaran (status saat ini: ' . $payable->status_label . ').');
        }

        // Cek apakah sudah ada bukti yang sedang menunggu verifikasi atau sudah diverifikasi
        $sedangDiproses = Pembayaran::queryUntukPayable($payable)
            ->whereIn('status', ['menunggu', 'diverifikasi'])
            ->exists();

        if ($sedangDiproses) {
            return $this->redirectDetailPengunjung($jenis, $payable)
                ->with('error', 'Bukti pembayaran untuk transaksi ini sudah diunggah dan sedang menunggu verifikasi kasir.');
        }

        // Ambil catatan penolakan terakhir jika ini merupakan unggah ulang
        $pembayaranDitolak = Pembayaran::queryUntukPayable($payable)
            ->where('status', 'ditolak')
            ->latest()
            ->first();

        $configPembayaran = config('pembayaran');

        return view('pengunjung.pembayaran.create', compact(
            'jenis',
            'payable',
            'pembayaranDitolak',
            'configPembayaran'
        ));
    }

    /**
     * Menyimpan bukti pembayaran unggahan pengunjung dengan status awal "menunggu".
     * Hak akses: Khusus Pengunjung pemilik transaksi terkait.
     */
    public function storeOnline(StorePembayaranOnlineRequest $request, string $jenis, int $id): RedirectResponse
    {
        Gate::authorize('createOnline', Pembayaran::class);

        $payable = $this->resolvePayable($jenis, $id);
        $this->pastikanMilikPengunjung($payable);

        if ($payable->status !== 'menunggu') {
            return $this->redirectDetailPengunjung($jenis, $payable)
                ->with('error', 'Transaksi ini tidak dapat dibayar karena statusnya bukan menunggu.');
        }

        // Cegah duplikasi unggahan saat bukti sebelumnya masih menunggu/diverifikasi
        if (Pembayaran::queryUntukPayable($payable)->whereIn('status', ['menunggu', 'diverifikasi'])->exists()) {
            return $this->redirectDetailPengunjung($jenis, $payable)
                ->with('error', 'Bukti pembayaran sebelumnya masih dalam proses verifikasi.');
        }

        $validated = $request->validated();

        try {
            $this->pembayaranService->buatPembayaranOnline(
                $payable,
                $validated['metode'],
                $request->file('bukti_pembayaran'),
                $validated['catatan'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return $this->redirectDetailPengunjung($jenis, $payable)
                ->with('error', $e->getMessage());
        }

        return $this->redirectDetailPengunjung($jenis, $payable)
            ->with('success', 'Bukti pembayaran berhasil diunggah. Status pembayaran saat ini: Menunggu Verifikasi kasir.');
    }

    // =========================================================================
    // BAGIAN 2: OPERASIONAL DASHBOARD (ADMIN, KASIR, & OWNER)
    // =========================================================================

    /**
     * Menampilkan daftar seluruh pembayaran masuk dengan filter status, metode, jenis, dan tanggal.
     * Hak akses: Admin (kelola + hapus), Kasir (verifikasi/tolak + tunai), Owner (hanya melihat).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Pembayaran::class);

        $query = Pembayaran::with(['payable', 'petugasVerifikasi'])->latest('tanggal_bayar')->latest('id');

        // Filter status pembayaran
        if ($request->filled('status') && array_key_exists($request->status, self::STATUS_LIST)) {
            $query->where('status', $request->status);
        }

        // Filter metode pembayaran
        if ($request->filled('metode') && array_key_exists($request->metode, self::METODE_LIST)) {
            $query->where('metode', $request->metode);
        }

        // Filter jenis transaksi (tiket / sewa) - toleran terhadap alias morph maupun FQCN lama
        if ($request->jenis === 'tiket') {
            $query->whereIn('payable_type', ['tiket', PembelianTiket::class]);
        } elseif ($request->jenis === 'sewa') {
            $query->whereIn('payable_type', ['sewa', Penyewaan::class]);
        }

        // Filter rentang tanggal bayar
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_bayar', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal_bayar', '<=', $request->tanggal_selesai);
        }

        // Pencarian kode transaksi atau nama pelanggan di relasi polimorfik (escape wildcard LIKE)
        if ($request->filled('search')) {
            [$pattern, $escape] = self::polaLikeAman(trim($request->search));
            $tiketIds = PembelianTiket::query()
                ->select('id')
                ->whereRaw("kode_tiket LIKE ? ESCAPE '{$escape}'", [$pattern])
                ->orWhereRaw("nama_pembeli LIKE ? ESCAPE '{$escape}'", [$pattern]);
            $sewaIds = Penyewaan::query()
                ->select('id')
                ->whereRaw("kode_sewa LIKE ? ESCAPE '{$escape}'", [$pattern])
                ->orWhereRaw("nama_penyewa LIKE ? ESCAPE '{$escape}'", [$pattern]);

            $query->where(function ($q) use ($pattern, $escape, $tiketIds, $sewaIds) {
                $q->whereRaw("catatan LIKE ? ESCAPE '{$escape}'", [$pattern])
                  ->orWhere(function ($sub) use ($tiketIds) {
                      $sub->whereIn('payable_type', ['tiket', PembelianTiket::class])
                          ->whereIn('payable_id', $tiketIds);
                  })
                  ->orWhere(function ($sub) use ($sewaIds) {
                      $sub->whereIn('payable_type', ['sewa', Penyewaan::class])
                          ->whereIn('payable_id', $sewaIds);
                  });
            });
        }

        $ringkasan = [
            'menunggu' => (clone $query)->where('status', 'menunggu')->count(),
            'diverifikasi_total' => (float) (clone $query)->where('status', 'diverifikasi')->sum('jumlah'),
            'ditolak' => (clone $query)->where('status', 'ditolak')->count(),
        ];

        $pembayarans = $query->paginate(12)->withQueryString();
        $statusList = self::STATUS_LIST;
        $metodeList = self::METODE_LIST;

        return view('pembayaran.index', compact('pembayarans', 'statusList', 'metodeList', 'ringkasan'));
    }

    /**
     * Menampilkan form pencatatan pembayaran tunai langsung oleh Kasir/Admin (tanpa file bukti).
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function createTunai(Request $request): View
    {
        Gate::authorize('createTunai', Pembayaran::class);

        // Ambil transaksi tiket & penyewaan yang belum memiliki pembayaran berstatus diverifikasi
        $tiketBelumBayar = PembelianTiket::with('tiket')
            ->where('status', '!=', 'dibatalkan')
            ->whereDoesntHave('pembayarans', fn ($q) => $q->where('status', 'diverifikasi'))
            ->latest()
            ->get();

        $sewaBelumBayar = Penyewaan::with('fasilitasSewa')
            ->where('status', '!=', 'dibatalkan')
            ->whereDoesntHave('pembayarans', fn ($q) => $q->where('status', 'diverifikasi'))
            ->latest()
            ->get();

        $selectedKey = null;
        if ($request->filled('jenis') && $request->filled('id')) {
            $selectedKey = $request->jenis . ':' . (int) $request->id;
        }

        return view('pembayaran.create-tunai', compact('tiketBelumBayar', 'sewaBelumBayar', 'selectedKey'));
    }

    /**
     * Mencatat pembayaran tunai langsung (tanpa bukti) dengan status langsung diverifikasi.
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function storeTunai(StorePembayaranTunaiRequest $request): RedirectResponse
    {
        Gate::authorize('createTunai', Pembayaran::class);

        [$jenis, $id] = explode(':', $request->validated()['payable_key']);
        $payable = $this->resolvePayable($jenis, (int) $id);

        if ($payable->status === 'dibatalkan') {
            return back()
                ->withInput()
                ->with('error', 'Transaksi yang dibatalkan tidak dapat dicatat pembayarannya.');
        }

        if (Pembayaran::queryUntukPayable($payable)->where('status', 'diverifikasi')->exists()) {
            return back()
                ->withInput()
                ->with('error', 'Transaksi tersebut sudah memiliki pembayaran yang diverifikasi.');
        }

        try {
            $pembayaran = $this->pembayaranService->catatPembayaranTunai(
                $payable,
                Auth::user(),
                $request->validated()['catatan'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pembayaran.show', $pembayaran)
            ->with('success', 'Pembayaran tunai berhasil dicatat dan langsung diverifikasi.');
    }

    /**
     * Menampilkan detail pembayaran beserta pratinjau file bukti dan tombol Verifikasi / Tolak.
     * Hak akses: Admin, Kasir, dan Owner (Owner hanya lihat).
     */
    public function show(Pembayaran $pembayaran): View
    {
        Gate::authorize('viewAny', Pembayaran::class);
        Gate::authorize('view', $pembayaran);

        $pembayaran->load(['payable', 'petugasVerifikasi']);

        if ($pembayaran->payable instanceof PembelianTiket) {
            $pembayaran->payable->load('tiket');
        } elseif ($pembayaran->payable instanceof Penyewaan) {
            $pembayaran->payable->load('fasilitasSewa');
        }

        return view('pembayaran.show', compact('pembayaran'));
    }

    /**
     * Memverifikasi pembayaran dan memperbarui status transaksi terkait dalam DB transaction.
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function verifikasi(VerifikasiPembayaranRequest $request, Pembayaran $pembayaran): RedirectResponse
    {
        Gate::authorize('verify', $pembayaran);

        if ($pembayaran->status !== 'menunggu') {
            return redirect()
                ->route('pembayaran.show', $pembayaran)
                ->with('error', 'Pembayaran ini sudah diproses sebelumnya (status: ' . $pembayaran->status_label . ').');
        }

        try {
            $this->pembayaranService->verifikasi(
                $pembayaran,
                Auth::user(),
                $request->validated()['catatan'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('pembayaran.show', $pembayaran)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pembayaran.show', $pembayaran)
            ->with('success', 'Pembayaran berhasil diverifikasi dan status transaksi terkait telah diperbarui otomatis.');
    }

    /**
     * Menolak pembayaran dengan catatan alasan dalam DB transaction.
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function tolak(TolakPembayaranRequest $request, Pembayaran $pembayaran): RedirectResponse
    {
        Gate::authorize('verify', $pembayaran);

        if ($pembayaran->status !== 'menunggu') {
            return redirect()
                ->route('pembayaran.show', $pembayaran)
                ->with('error', 'Pembayaran ini sudah diproses sebelumnya (status: ' . $pembayaran->status_label . ').');
        }

        try {
            $this->pembayaranService->tolak(
                $pembayaran,
                Auth::user(),
                $request->validated()['catatan']
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('pembayaran.show', $pembayaran)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pembayaran.show', $pembayaran)
            ->with('success', 'Pembayaran telah ditolak dengan catatan. Pengunjung dapat mengunggah ulang bukti pembayaran.');
    }

    /**
     * Menyajikan file bukti pembayaran dari storage privat secara aman berdasarkan Policy.
     * Hak akses: Admin, Owner, Kasir, dan Pengunjung pemilik transaksi sendiri.
     */
    public function bukti(Pembayaran $pembayaran): StreamedResponse
    {
        $pembayaran->load('payable');
        Gate::authorize('view', $pembayaran);

        if (! $pembayaran->bukti_pembayaran
            || ! Storage::disk(PembayaranService::STORAGE_DISK)->exists($pembayaran->bukti_pembayaran)
        ) {
            abort(404, 'File bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk(PembayaranService::STORAGE_DISK)->response($pembayaran->bukti_pembayaran);
    }

    /**
     * Menghapus catatan pembayaran dan file buktinya (khusus Admin).
     * Pembayaran berstatus "diverifikasi" tidak boleh dihapus secara mandiri.
     */
    public function destroy(Pembayaran $pembayaran): RedirectResponse
    {
        if ($pembayaran->status === 'diverifikasi') {
            return redirect()
                ->route('pembayaran.index')
                ->with('error', 'Pembayaran yang sudah diverifikasi tidak dapat dihapus secara mandiri demi keutuhan pencatatan keuangan.');
        }

        Gate::authorize('delete', $pembayaran);

        try {
            $this->pembayaranService->hapus($pembayaran);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('pembayaran.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pembayaran.index')
            ->with('success', 'Data pembayaran berhasil dihapus.');
    }

    // =========================================================================
    // HELPER PRIVAT
    // =========================================================================

    private function resolvePayable(string $jenis, int $id): PembelianTiket|Penyewaan
    {
        return match ($jenis) {
            'tiket' => PembelianTiket::with('tiket')->findOrFail($id),
            'sewa' => Penyewaan::with('fasilitasSewa')->findOrFail($id),
            default => abort(404),
        };
    }

    private function pastikanMilikPengunjung(PembelianTiket|Penyewaan $payable): void
    {
        if ($payable->user_id !== Auth::id()) {
            abort(403, 'Anda tidak berhak mengakses pembayaran milik pengguna lain.');
        }
    }

    private function redirectDetailPengunjung(string $jenis, PembelianTiket|Penyewaan $payable): RedirectResponse
    {
        if ($jenis === 'tiket') {
            return redirect()->route('pembelian-tiket.pengunjung.show', $payable);
        }

        return redirect()->route('penyewaan.pengunjung.show', $payable);
    }
}
