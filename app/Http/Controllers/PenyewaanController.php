<?php

namespace App\Http\Controllers;

use App\Http\Requests\Penyewaan\StorePenyewaanLoketRequest;
use App\Http\Requests\Penyewaan\StorePenyewaanOnlineRequest;
use App\Http\Requests\Penyewaan\UpdateStatusPenyewaanRequest;
use App\Models\FasilitasSewa;
use App\Models\Penyewaan;
use App\Services\PenyewaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PenyewaanController extends Controller
{
    /**
     * Daftar opsi status penyewaan beserta label Bahasa Indonesia.
     */
    private const STATUS_LIST = [
        'menunggu' => 'Menunggu',
        'terkonfirmasi' => 'Terkonfirmasi',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function __construct(
        private readonly PenyewaanService $penyewaanService
    ) {}

    // =========================================================================
    // BAGIAN 1: PENGUNJUNG (PENGAJUAN SEWA ONLINE & RIWAYAT)
    // =========================================================================

    /**
     * Menampilkan riwayat penyewaan milik pengunjung yang sedang login.
     * Hak akses: Khusus Pengunjung.
     */
    public function riwayatPengunjung(Request $request): View
    {
        Gate::authorize('createOnline', Penyewaan::class);

        $query = Penyewaan::with(['fasilitasSewa', 'pembayaran'])
            ->where('user_id', Auth::id())
            ->latest();

        if ($request->filled('status') && array_key_exists($request->status, self::STATUS_LIST)) {
            $query->where('status', $request->status);
        }

        $penyewaans = $query->paginate(10)->withQueryString();
        $statusList = self::STATUS_LIST;

        return view('pengunjung.sewa.index', compact('penyewaans', 'statusList'));
    }

    /**
     * Menampilkan form pengajuan sewa untuk satu aula/penginapan beserta kalender tanggal terisi.
     * Hak akses: Khusus Pengunjung.
     */
    public function createOnline(FasilitasSewa $fasilitasSewa): View|RedirectResponse
    {
        Gate::authorize('createOnline', Penyewaan::class);

        if ($fasilitasSewa->status_ketersediaan !== 'tersedia') {
            return redirect()
                ->route('sewa.show', $fasilitasSewa)
                ->with('error', 'Fasilitas "' . $fasilitasSewa->nama . '" sedang tidak tersedia untuk disewa saat ini.');
        }

        $jadwalTerisi = $this->penyewaanService->jadwalTerisi($fasilitasSewa->id);
        $tanggalTerisi = $this->penyewaanService->daftarTanggalTerisi($fasilitasSewa->id);

        return view('pengunjung.sewa.create', compact('fasilitasSewa', 'jadwalTerisi', 'tanggalTerisi'));
    }

    /**
     * Menyimpan pengajuan penyewaan online pengunjung setelah validasi ketersediaan (cek bentrok).
     * Hak akses: Khusus Pengunjung.
     */
    public function storeOnline(StorePenyewaanOnlineRequest $request, FasilitasSewa $fasilitasSewa): RedirectResponse
    {
        Gate::authorize('createOnline', Penyewaan::class);

        if ($fasilitasSewa->status_ketersediaan !== 'tersedia') {
            return redirect()
                ->route('sewa.show', $fasilitasSewa)
                ->with('error', 'Fasilitas "' . $fasilitasSewa->nama . '" sedang tidak tersedia untuk disewa.');
        }

        $validated = $request->validated();

        // Cek ketersediaan melalui layanan terpusat (tolak jika bentrok menunggu/terkonfirmasi)
        if ($this->penyewaanService->isBentrok(
            $fasilitasSewa->id,
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai']
        )) {
            return back()
                ->withInput()
                ->withErrors(['tanggal_mulai' => PenyewaanService::PESAN_BENTROK])
                ->with('error', PenyewaanService::PESAN_BENTROK);
        }

        $totalHarga = $this->penyewaanService->hitungTotalHarga(
            $fasilitasSewa,
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai']
        );

        $penyewaan = DB::transaction(function () use ($fasilitasSewa, $validated, $totalHarga) {
            return Penyewaan::create([
                'kode_sewa' => Penyewaan::generateKodeSewa(),
                'user_id' => Auth::id(),
                'fasilitas_sewa_id' => $fasilitasSewa->id,
                'nama_penyewa' => trim($validated['nama_penyewa']),
                'no_telepon' => trim($validated['no_telepon']),
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'total_harga' => $totalHarga,
                'sumber' => 'online',
                'status' => 'menunggu',
                'dibuat_oleh' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('penyewaan.pengunjung.show', $penyewaan)
            ->with('success', 'Pengajuan sewa berhasil dibuat dengan kode ' . $penyewaan->kode_sewa . '. Status saat ini: Menunggu.');
    }

    /**
     * Menampilkan detail bukti pengajuan sewa milik pengunjung sendiri.
     * Hak akses: Khusus pemilik penyewaan (Policy).
     */
    public function showPengunjung(Penyewaan $penyewaan): View
    {
        Gate::authorize('view', $penyewaan);

        $penyewaan->load(['fasilitasSewa', 'user', 'pembayaran']);

        return view('pengunjung.sewa.show', compact('penyewaan'));
    }

    // =========================================================================
    // BAGIAN 2: DASHBOARD OPERASIONAL (ADMIN, KASIR, & OWNER)
    // =========================================================================

    /**
     * Menampilkan daftar seluruh penyewaan masuk dengan filter status, fasilitas, sumber, dan tanggal.
     * Hak akses: Admin (kelola + hapus), Kasir (kelola + input loket), Owner (hanya melihat).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Penyewaan::class);

        $query = Penyewaan::with(['fasilitasSewa', 'user', 'petugasKasir'])->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('kode_sewa', 'like', "%{$search}%")
                  ->orWhere('nama_penyewa', 'like', "%{$search}%")
                  ->orWhere('no_telepon', 'like', "%{$search}%");
            });
        }

        if ($request->filled('fasilitas_sewa_id')) {
            $query->where('fasilitas_sewa_id', (int) $request->fasilitas_sewa_id);
        }

        if ($request->filled('status') && array_key_exists($request->status, self::STATUS_LIST)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('sumber') && in_array($request->sumber, ['online', 'loket'], true)) {
            $query->where('sumber', $request->sumber);
        }

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_selesai', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal_mulai', '<=', $request->tanggal_selesai);
        }

        $ringkasan = [
            'total_transaksi' => (clone $query)->count(),
            'penyewaan_aktif' => (clone $query)->whereIn('status', ['menunggu', 'terkonfirmasi'])->count(),
            'total_pendapatan' => (float) (clone $query)->whereIn('status', ['terkonfirmasi', 'selesai'])->sum('total_harga'),
        ];

        $penyewaans = $query->paginate(12)->withQueryString();
        $fasilitasList = FasilitasSewa::orderBy('jenis')->orderBy('nama')->get();
        $statusList = self::STATUS_LIST;

        return view('penyewaan.index', compact('penyewaans', 'fasilitasList', 'statusList', 'ringkasan'));
    }

    /**
     * Menampilkan form input penyewaan loket (atas nama pengunjung yang datang langsung).
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function createLoket(Request $request): View
    {
        Gate::authorize('createLoket', Penyewaan::class);

        $fasilitasList = FasilitasSewa::tersedia()->orderBy('jenis')->orderBy('harga')->get();
        $selectedFasilitasId = $request->query('fasilitas_sewa_id');

        // Peta jadwal terisi per fasilitas untuk tampilan kalender & info cepat kasir
        $jadwalMap = $fasilitasList->mapWithKeys(function ($fasilitas) {
            return [
                $fasilitas->id => $this->penyewaanService->jadwalTerisi($fasilitas->id)->map(fn ($j) => [
                    'mulai' => $j->tanggal_mulai->format('d M Y'),
                    'selesai' => $j->tanggal_selesai->format('d M Y'),
                    'status' => $j->status_label,
                ])->values(),
            ];
        });

        return view('penyewaan.create-loket', compact('fasilitasList', 'selectedFasilitasId', 'jadwalMap'));
    }

    /**
     * Menyimpan penyewaan langsung dari loket (walk-in) setelah mengecek ketersediaan tanggal.
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function storeLoket(StorePenyewaanLoketRequest $request): RedirectResponse
    {
        Gate::authorize('createLoket', Penyewaan::class);

        $validated = $request->validated();
        $fasilitas = FasilitasSewa::tersedia()->findOrFail($validated['fasilitas_sewa_id']);

        // Cek bentrok lewat layanan terpusat
        if ($this->penyewaanService->isBentrok(
            $fasilitas->id,
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai']
        )) {
            return back()
                ->withInput()
                ->withErrors(['tanggal_mulai' => PenyewaanService::PESAN_BENTROK])
                ->with('error', PenyewaanService::PESAN_BENTROK);
        }

        $totalHarga = $this->penyewaanService->hitungTotalHarga(
            $fasilitas,
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai']
        );

        $penyewaan = DB::transaction(function () use ($fasilitas, $validated, $totalHarga) {
            return Penyewaan::create([
                'kode_sewa' => Penyewaan::generateKodeSewa(),
                'user_id' => null, // Walk-in langsung di loket tanpa akun pengunjung
                'fasilitas_sewa_id' => $fasilitas->id,
                'nama_penyewa' => trim($validated['nama_penyewa']),
                'no_telepon' => trim($validated['no_telepon']),
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'total_harga' => $totalHarga,
                'sumber' => 'loket',
                'status' => 'terkonfirmasi',
                'dibuat_oleh' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('penyewaan.show', $penyewaan)
            ->with('success', 'Penyewaan loket berhasil dicatat dengan kode ' . $penyewaan->kode_sewa . '.');
    }

    /**
     * Menampilkan detail penyewaan di panel dashboard.
     * Hak akses: Admin, Kasir, dan Owner (Owner hanya lihat).
     */
    public function show(Penyewaan $penyewaan): View
    {
        Gate::authorize('viewAny', Penyewaan::class);
        Gate::authorize('view', $penyewaan);

        $penyewaan->load(['fasilitasSewa', 'user', 'petugasKasir']);
        $statusList = self::STATUS_LIST;

        return view('penyewaan.show', compact('penyewaan', 'statusList'));
    }

    /**
     * Mengubah status penyewaan (verifikasi/konfirmasi/selesai/dibatalkan).
     * Jika status diubah kembali ke menunggu/terkonfirmasi, tetap dicek agar tidak bentrok.
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function updateStatus(UpdateStatusPenyewaanRequest $request, Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('updateStatus', $penyewaan);

        $statusBaru = $request->validated()['status'];

        // Cegah konflik jadwal bila mengaktifkan kembali penyewaan yang sempat dibatalkan/selesai
        if (in_array($statusBaru, ['menunggu', 'terkonfirmasi'], true)
            && ! in_array($penyewaan->status, ['menunggu', 'terkonfirmasi'], true)
        ) {
            if ($this->penyewaanService->isBentrok(
                $penyewaan->fasilitas_sewa_id,
                $penyewaan->tanggal_mulai->toDateString(),
                $penyewaan->tanggal_selesai->toDateString(),
                $penyewaan->id
            )) {
                return redirect()
                    ->back()
                    ->with('error', 'Status tidak dapat diaktifkan kembali: ' . PenyewaanService::PESAN_BENTROK);
            }
        }

        $penyewaan->update(['status' => $statusBaru]);

        return redirect()
            ->back()
            ->with('success', 'Status penyewaan ' . $penyewaan->kode_sewa . ' berhasil diubah menjadi "' . $penyewaan->status_label . '".');
    }

    /**
     * Menghapus data penyewaan dari database.
     * Hak akses: Khusus Admin.
     */
    public function destroy(Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('delete', $penyewaan);

        $kode = $penyewaan->kode_sewa;
        $penyewaan->delete();

        return redirect()
            ->route('penyewaan.index')
            ->with('success', 'Data penyewaan ' . $kode . ' berhasil dihapus.');
    }
}
