<?php

namespace App\Http\Controllers;

use App\Http\Requests\Penyewaan\StorePenyewaanLoketRequest;
use App\Http\Requests\Penyewaan\StorePenyewaanOnlineRequest;
use App\Http\Requests\Penyewaan\UpdateStatusPenyewaanRequest;
use App\Models\FasilitasSewa;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\LaporanService;
use App\Services\PembayaranService;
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
    private const STATUS_LIST = Penyewaan::STATUS_LABELS;

    public function __construct(
        private readonly PenyewaanService $penyewaanService,
        private readonly PembayaranService $pembayaranService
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
     * Kunci baris fasilitas di dalam transaksi untuk mencegah race condition (double booking).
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
        $user = Auth::user();

        if ($user->jumlahBookingMenunggu() >= User::MAKS_BOOKING_MENUNGGU) {
            return back()
                ->withInput()
                ->withErrors(['tanggal_mulai' => 'Batas maksimal ' . User::MAKS_BOOKING_MENUNGGU . ' pesanan berstatus menunggu telah tercapai.'])
                ->with('error', 'Anda masih memiliki ' . User::MAKS_BOOKING_MENUNGGU . ' pesanan (tiket/penyewaan) berstatus menunggu. Selesaikan pembayaran atau batalkan pesanan sebelumnya.');
        }

        // Cek bentrok awal untuk umpan balik cepat sebelum masuk transaksi terkunci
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

        $hasil = Penyewaan::buatDenganKodeUnik(fn () => DB::transaction(function () use ($fasilitasSewa, $validated, $user) {
            /** @var FasilitasSewa $terkunci */
            $terkunci = FasilitasSewa::query()
                ->lockForUpdate()
                ->findOrFail($fasilitasSewa->id);

            if ($terkunci->status_ketersediaan !== 'tersedia') {
                return ['gagal' => 'tidak_tersedia', 'nama_fasilitas' => $terkunci->nama];
            }

            if ($this->penyewaanService->isBentrok(
                $terkunci->id,
                $validated['tanggal_mulai'],
                $validated['tanggal_selesai']
            )) {
                return ['gagal' => 'bentrok'];
            }

            $totalHarga = $this->penyewaanService->hitungTotalHarga(
                $terkunci,
                $validated['tanggal_mulai'],
                $validated['tanggal_selesai']
            );

            $penyewaan = Penyewaan::create([
                'kode_sewa' => Penyewaan::generateKodeSewa(),
                'user_id' => $user->id,
                'fasilitas_sewa_id' => $terkunci->id,
                'nama_penyewa' => trim($validated['nama_penyewa']),
                'no_telepon' => trim($validated['no_telepon']),
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'total_harga' => $totalHarga,
                'sumber' => 'online',
                'status' => 'menunggu',
                'dibuat_oleh' => $user->id,
            ]);

            return ['penyewaan' => $penyewaan];
        }));

        if (($hasil['gagal'] ?? null) === 'tidak_tersedia') {
            return redirect()
                ->route('sewa.show', $fasilitasSewa)
                ->with('error', 'Fasilitas "' . $hasil['nama_fasilitas'] . '" sedang tidak tersedia untuk disewa.');
        }

        if (($hasil['gagal'] ?? null) === 'bentrok') {
            return back()
                ->withInput()
                ->withErrors(['tanggal_mulai' => PenyewaanService::PESAN_BENTROK])
                ->with('error', PenyewaanService::PESAN_BENTROK);
        }

        $penyewaan = $hasil['penyewaan'];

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
            [$pattern, $escape] = self::polaLikeAman(trim($request->search));
            $query->where(function ($q) use ($pattern, $escape) {
                $q->whereRaw("kode_sewa LIKE ? ESCAPE '{$escape}'", [$pattern])
                  ->orWhereRaw("nama_penyewa LIKE ? ESCAPE '{$escape}'", [$pattern])
                  ->orWhereRaw("no_telepon LIKE ? ESCAPE '{$escape}'", [$pattern]);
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
            'total_pendapatan' => (float) (clone $query)->whereIn('status', LaporanService::STATUS_SEWA_PENDAPATAN)->sum('total_harga'),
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
     * Menyimpan penyewaan langsung dari loket (walk-in) dan mencatat pembayaran tunainya
     * secara atomik dalam satu transaksi database dengan row-lock pada fasilitas.
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function storeLoket(StorePenyewaanLoketRequest $request): RedirectResponse
    {
        Gate::authorize('createLoket', Penyewaan::class);

        $validated = $request->validated();
        $petugas = Auth::user();

        if ($this->penyewaanService->isBentrok(
            (int) $validated['fasilitas_sewa_id'],
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai']
        )) {
            return back()
                ->withInput()
                ->withErrors(['tanggal_mulai' => PenyewaanService::PESAN_BENTROK])
                ->with('error', PenyewaanService::PESAN_BENTROK);
        }

        $hasil = Penyewaan::buatDenganKodeUnik(fn () => DB::transaction(function () use ($validated, $petugas) {
            /** @var FasilitasSewa $terkunci */
            $terkunci = FasilitasSewa::query()
                ->lockForUpdate()
                ->findOrFail($validated['fasilitas_sewa_id']);

            if ($terkunci->status_ketersediaan !== 'tersedia') {
                return ['gagal' => 'tidak_tersedia', 'nama_fasilitas' => $terkunci->nama, 'id_fasilitas' => $terkunci->id];
            }

            if ($this->penyewaanService->isBentrok(
                $terkunci->id,
                $validated['tanggal_mulai'],
                $validated['tanggal_selesai']
            )) {
                return ['gagal' => 'bentrok'];
            }

            $totalHarga = $this->penyewaanService->hitungTotalHarga(
                $terkunci,
                $validated['tanggal_mulai'],
                $validated['tanggal_selesai']
            );

            $penyewaan = Penyewaan::create([
                'kode_sewa' => Penyewaan::generateKodeSewa(),
                'user_id' => null, // Walk-in langsung di loket tanpa akun pengunjung
                'fasilitas_sewa_id' => $terkunci->id,
                'nama_penyewa' => trim($validated['nama_penyewa']),
                'no_telepon' => trim($validated['no_telepon']),
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'total_harga' => $totalHarga,
                'sumber' => 'loket',
                'status' => 'menunggu',
                'dibuat_oleh' => $petugas->id,
            ]);

            $this->pembayaranService->catatPembayaranTunai(
                $penyewaan,
                $petugas,
                'Pembayaran tunai sewa langsung di loket.'
            );

            return ['penyewaan' => $penyewaan];
        }));

        if (($hasil['gagal'] ?? null) === 'tidak_tersedia') {
            return redirect()
                ->route('sewa.show', $hasil['id_fasilitas'])
                ->with('error', 'Fasilitas "' . $hasil['nama_fasilitas'] . '" sedang tidak tersedia untuk disewa.');
        }

        if (($hasil['gagal'] ?? null) === 'bentrok') {
            return back()
                ->withInput()
                ->withErrors(['tanggal_mulai' => PenyewaanService::PESAN_BENTROK])
                ->with('error', PenyewaanService::PESAN_BENTROK);
        }

        $penyewaan = $hasil['penyewaan'];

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
        $statusList = Penyewaan::opsiStatusUntuk($penyewaan->status);

        return view('penyewaan.show', compact('penyewaan', 'statusList'));
    }

    /**
     * Mengubah status penyewaan sesuai peta transisi status yang diizinkan.
     * Konfirmasi dari "menunggu" hanya melalui PembayaranService (bukan manual).
     * Hak akses: Khusus Admin dan Kasir.
     */
    public function updateStatus(UpdateStatusPenyewaanRequest $request, Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('updateStatus', $penyewaan);

        $statusBaru = $request->validated()['status'];

        $hasil = DB::transaction(function () use ($penyewaan, $statusBaru) {
            /** @var Penyewaan $terkunci */
            $terkunci = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($penyewaan->getKey());

            if (! Penyewaan::transisiDiizinkan($terkunci->status, $statusBaru)) {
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
                ->with('error', 'Perubahan status tidak diizinkan: status "' . $hasil['dari'] . '" tidak dapat diubah menjadi "' . (self::STATUS_LIST[$statusBaru] ?? $statusBaru) . '". Konfirmasi sewa dilakukan melalui menu Pembayaran.');
        }

        $penyewaan->status = $statusBaru;

        return redirect()
            ->back()
            ->with('success', 'Status penyewaan ' . $penyewaan->kode_sewa . ' berhasil diubah menjadi "' . $hasil['status_label'] . '".');
    }

    /**
     * Menghapus data penyewaan beserta catatan pembayaran dan file buktinya.
     * Hak akses: Khusus Admin.
     */
    public function destroy(Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('delete', $penyewaan);

        $kode = $penyewaan->kode_sewa;

        DB::transaction(function () use ($penyewaan) {
            $terkunci = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($penyewaan->getKey());

            $this->pembayaranService->hapusUntukTransaksi($terkunci);
            $terkunci->delete();
        });

        return redirect()
            ->route('penyewaan.index')
            ->with('success', 'Data penyewaan ' . $kode . ' beserta pembayaran terkait berhasil dihapus.');
    }
}
