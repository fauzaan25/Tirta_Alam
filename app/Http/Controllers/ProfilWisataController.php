<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilWisata\StoreProfilWisataRequest;
use App\Http\Requests\ProfilWisata\UpdateProfilWisataRequest;
use App\Models\ProfilWisata;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfilWisataController extends Controller
{
    /**
     * Daftar label kategori profil wisata yang tersedia.
     */
    private const KATEGORI_LIST = [
        'profil' => 'Profil Wisata',
        'fasilitas' => 'Fasilitas',
        'wahana' => 'Wahana',
        'info_lain' => 'Informasi Lain',
    ];

    /**
     * Menampilkan daftar konten profil wisata di panel dashboard.
     * Hak akses: Admin (CRUD), Owner & Kasir (hanya melihat).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProfilWisata::class);

        $query = ProfilWisata::query()->orderBy('urutan')->orderBy('id');

        // Filter pencarian judul atau isi
        if ($request->filled('search')) {
            [$pattern, $escape] = self::polaLikeAman(trim($request->search));
            $query->where(function ($q) use ($pattern, $escape) {
                $q->whereRaw("judul LIKE ? ESCAPE '{$escape}'", [$pattern])
                  ->orWhereRaw("isi LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        // Filter berdasarkan kategori
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $profils = $query->paginate(10)->withQueryString();
        $kategoriList = self::KATEGORI_LIST;

        return view('profil-wisata.index', compact('profils', 'kategoriList'));
    }

    /**
     * Menampilkan form tambah konten profil wisata.
     * Hak akses: Khusus Admin.
     */
    public function create(): View
    {
        Gate::authorize('create', ProfilWisata::class);

        $kategoriList = self::KATEGORI_LIST;
        $nextUrutan = (ProfilWisata::max('urutan') ?? 0) + 1;

        return view('profil-wisata.create', compact('kategoriList', 'nextUrutan'));
    }

    /**
     * Menyimpan konten profil wisata baru beserta unggahan gambar (opsional).
     * Hak akses: Khusus Admin.
     */
    public function store(StoreProfilWisataRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProfilWisata::class);

        $data = $request->validated();

        // Simpan file gambar ke disk public (storage/app/public/profil-wisata)
        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('profil-wisata', 'public');
        }

        $data['urutan'] = $data['urutan'] ?? 0;

        ProfilWisata::create($data);

        return redirect()
            ->route('profil-wisata.index')
            ->with('success', 'Konten profil wisata "' . $data['judul'] . '" berhasil ditambahkan.');
    }

    /**
     * Menampilkan form ubah konten profil wisata.
     * Hak akses: Khusus Admin.
     */
    public function edit(ProfilWisata $profilWisata): View
    {
        Gate::authorize('update', $profilWisata);

        $kategoriList = self::KATEGORI_LIST;

        return view('profil-wisata.edit', compact('profilWisata', 'kategoriList'));
    }

    /**
     * Memperbarui konten profil wisata dan mengelola pergantian/penghapusan gambar.
     * Hak akses: Khusus Admin.
     */
    public function update(UpdateProfilWisataRequest $request, ProfilWisata $profilWisata): RedirectResponse
    {
        Gate::authorize('update', $profilWisata);

        $data = $request->validated();
        unset($data['hapus_gambar']);

        // Jika gambar baru diunggah, hapus gambar lama lalu simpan yang baru
        if ($request->hasFile('gambar')) {
            if ($profilWisata->gambar) {
                Storage::disk('public')->delete($profilWisata->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('profil-wisata', 'public');
        } elseif ($request->boolean('hapus_gambar')) {
            // Hapus gambar lama jika admin mencentang opsi hapus gambar
            if ($profilWisata->gambar) {
                Storage::disk('public')->delete($profilWisata->gambar);
            }
            $data['gambar'] = null;
        } else {
            // Pertahankan gambar lama jika tidak diubah
            unset($data['gambar']);
        }

        $data['urutan'] = $data['urutan'] ?? 0;

        $profilWisata->update($data);

        return redirect()
            ->route('profil-wisata.index')
            ->with('success', 'Konten profil wisata "' . $profilWisata->judul . '" berhasil diperbarui.');
    }

    /**
     * Menghapus konten profil wisata beserta file gambar terkait di storage.
     * Hak akses: Khusus Admin.
     */
    public function destroy(ProfilWisata $profilWisata): RedirectResponse
    {
        Gate::authorize('delete', $profilWisata);

        $judul = $profilWisata->judul;

        if ($profilWisata->gambar) {
            Storage::disk('public')->delete($profilWisata->gambar);
        }

        $profilWisata->delete();

        return redirect()
            ->route('profil-wisata.index')
            ->with('success', 'Konten profil wisata "' . $judul . '" berhasil dihapus.');
    }
}
