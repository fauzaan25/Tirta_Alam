<?php

namespace App\Http\Controllers;

use App\Http\Requests\FasilitasSewa\StoreFasilitasSewaRequest;
use App\Http\Requests\FasilitasSewa\UpdateFasilitasSewaRequest;
use App\Models\FasilitasSewa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FasilitasSewaController extends Controller
{
    /**
     * Menampilkan daftar data aula dan penginapan di panel dashboard.
     * Hak akses: Admin (CRUD), Owner & Kasir (hanya melihat daftar dan detail).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FasilitasSewa::class);

        $query = FasilitasSewa::query()
            ->withCount('penyewaans')
            ->orderBy('jenis')
            ->orderBy('harga');

        // Pencarian berdasarkan nama atau kelengkapan fasilitas
        if ($request->filled('search')) {
            [$pattern, $escape] = self::polaLikeAman(trim($request->search));
            $query->where(function ($q) use ($pattern, $escape) {
                $q->whereRaw("nama LIKE ? ESCAPE '{$escape}'", [$pattern])
                  ->orWhereRaw("fasilitas LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        // Filter berdasarkan jenis (aula / penginapan)
        if ($request->filled('jenis') && in_array($request->jenis, ['aula', 'penginapan'], true)) {
            $query->where('jenis', $request->jenis);
        }

        // Filter berdasarkan status ketersediaan
        if ($request->filled('status') && in_array($request->status, ['tersedia', 'tidak_tersedia'], true)) {
            $query->where('status_ketersediaan', $request->status);
        }

        $fasilitasList = $query->paginate(10)->withQueryString();

        return view('fasilitas-sewa.index', compact('fasilitasList'));
    }

    /**
     * Menampilkan detail lengkap satu aula atau penginapan di panel dashboard.
     * Hak akses: Admin, Owner, dan Kasir.
     */
    public function show(FasilitasSewa $fasilitasSewa): View
    {
        Gate::authorize('viewAny', FasilitasSewa::class);
        Gate::authorize('view', $fasilitasSewa);

        $fasilitasSewa->loadCount('penyewaans');

        return view('fasilitas-sewa.show', compact('fasilitasSewa'));
    }

    /**
     * Menampilkan form tambah aula atau penginapan baru.
     * Hak akses: Khusus Admin.
     */
    public function create(): View
    {
        Gate::authorize('create', FasilitasSewa::class);

        return view('fasilitas-sewa.create');
    }

    /**
     * Menyimpan data aula atau penginapan baru ke database.
     * Hak akses: Khusus Admin.
     */
    public function store(StoreFasilitasSewaRequest $request): RedirectResponse
    {
        Gate::authorize('create', FasilitasSewa::class);

        $data = $request->validated();

        FasilitasSewa::create($data);

        return redirect()
            ->route('fasilitas-sewa.index')
            ->with('success', 'Data ' . ucfirst($data['jenis']) . ' "' . $data['nama'] . '" berhasil ditambahkan.');
    }

    /**
     * Menampilkan form ubah data aula atau penginapan.
     * Hak akses: Khusus Admin.
     */
    public function edit(FasilitasSewa $fasilitasSewa): View
    {
        Gate::authorize('update', $fasilitasSewa);

        return view('fasilitas-sewa.edit', compact('fasilitasSewa'));
    }

    /**
     * Memperbarui data aula atau penginapan di database.
     * Hak akses: Khusus Admin.
     */
    public function update(UpdateFasilitasSewaRequest $request, FasilitasSewa $fasilitasSewa): RedirectResponse
    {
        Gate::authorize('update', $fasilitasSewa);

        $fasilitasSewa->update($request->validated());

        return redirect()
            ->route('fasilitas-sewa.index')
            ->with('success', 'Data "' . $fasilitasSewa->nama . '" berhasil diperbarui.');
    }

    /**
     * Menghapus data aula atau penginapan dari database.
     * Menolak penghapusan jika sudah pernah memiliki transaksi penyewaan.
     * Hak akses: Khusus Admin.
     */
    public function destroy(FasilitasSewa $fasilitasSewa): RedirectResponse
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403);
        }

        // Jaga keutuhan data riwayat penyewaan jika sudah pernah disewa
        if ($fasilitasSewa->penyewaans()->exists()) {
            return redirect()
                ->route('fasilitas-sewa.index')
                ->with('error', 'Penghapusan ditolak: "' . $fasilitasSewa->nama . '" sudah memiliki riwayat penyewaan. Silakan ubah status ketersediaannya menjadi Tidak Tersedia.');
        }

        Gate::authorize('delete', $fasilitasSewa);

        $nama = $fasilitasSewa->nama;
        $fasilitasSewa->delete();

        return redirect()
            ->route('fasilitas-sewa.index')
            ->with('success', 'Data "' . $nama . '" berhasil dihapus.');
    }
}
