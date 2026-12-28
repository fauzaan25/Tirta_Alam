<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tiket\StoreTiketRequest;
use App\Http\Requests\Tiket\UpdateTiketRequest;
use App\Models\Tiket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TiketController extends Controller
{
    /**
     * Menampilkan daftar seluruh master tiket masuk di panel dashboard.
     * Hak akses: Admin (CRUD), Owner & Kasir (hanya melihat).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Tiket::class);

        $query = Tiket::query()
            ->withCount('pembelianTikets')
            ->orderByDesc('aktif')
            ->orderBy('harga');

        // Pencarian berdasarkan nama tiket atau keterangan
        if ($request->filled('search')) {
            [$pattern, $escape] = self::polaLikeAman(trim($request->search));
            $query->where(function ($q) use ($pattern, $escape) {
                $q->whereRaw("nama_tiket LIKE ? ESCAPE '{$escape}'", [$pattern])
                  ->orWhereRaw("keterangan LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        // Filter berdasarkan status aktif / nonaktif
        if ($request->status === 'aktif') {
            $query->where('aktif', true);
        } elseif ($request->status === 'nonaktif') {
            $query->where('aktif', false);
        }

        $tikets = $query->paginate(10)->withQueryString();

        return view('tikets.index', compact('tikets'));
    }

    /**
     * Menampilkan form tambah jenis tiket baru.
     * Hak akses: Khusus Admin.
     */
    public function create(): View
    {
        Gate::authorize('create', Tiket::class);

        return view('tikets.create');
    }

    /**
     * Menyimpan jenis tiket baru ke database.
     * Hak akses: Khusus Admin.
     */
    public function store(StoreTiketRequest $request): RedirectResponse
    {
        Gate::authorize('create', Tiket::class);

        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        Tiket::create($data);

        return redirect()
            ->route('tikets.index')
            ->with('success', 'Jenis tiket "' . $data['nama_tiket'] . '" berhasil ditambahkan.');
    }

    /**
     * Menampilkan form ubah data tiket.
     * Hak akses: Khusus Admin.
     */
    public function edit(Tiket $tiket): View
    {
        Gate::authorize('update', $tiket);

        return view('tikets.edit', compact('tiket'));
    }

    /**
     * Memperbarui data tiket di database.
     * Hak akses: Khusus Admin.
     */
    public function update(UpdateTiketRequest $request, Tiket $tiket): RedirectResponse
    {
        Gate::authorize('update', $tiket);

        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        $tiket->update($data);

        return redirect()
            ->route('tikets.index')
            ->with('success', 'Data tiket "' . $tiket->nama_tiket . '" berhasil diperbarui.');
    }

    /**
     * Mengubah status aktif/nonaktif tiket secara cepat dari daftar.
     * Hak akses: Khusus Admin.
     */
    public function toggleAktif(Tiket $tiket): RedirectResponse
    {
        Gate::authorize('update', $tiket);

        $tiket->update([
            'aktif' => ! $tiket->aktif,
        ]);

        $statusTeks = $tiket->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('tikets.index')
            ->with('success', 'Tiket "' . $tiket->nama_tiket . '" berhasil ' . $statusTeks . '.');
    }

    /**
     * Menghapus tiket dari database.
     * Menolak penghapusan jika tiket sudah pernah dibeli dan menyarankan nonaktifkan.
     * Hak akses: Khusus Admin.
     */
    public function destroy(Tiket $tiket): RedirectResponse
    {
        // Pastikan hanya Admin yang dapat menjalankan aksi ini
        if (! Auth::user()?->isAdmin()) {
            abort(403);
        }

        // Aturan bisnis: tolak penghapusan jika tiket sudah pernah digunakan pada pembelian
        if ($tiket->pembelianTikets()->exists()) {
            return redirect()
                ->route('tikets.index')
                ->with('error', 'Penghapusan ditolak: Tiket "' . $tiket->nama_tiket . '" sudah pernah digunakan dalam transaksi pembelian. Silakan nonaktifkan tiket ini sebagai gantinya.');
        }

        Gate::authorize('delete', $tiket);

        $nama = $tiket->nama_tiket;
        $tiket->delete();

        return redirect()
            ->route('tikets.index')
            ->with('success', 'Tiket "' . $nama . '" berhasil dihapus.');
    }
}
