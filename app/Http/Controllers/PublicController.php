<?php

namespace App\Http\Controllers;

use App\Models\FasilitasSewa;
use App\Models\ProfilWisata;
use App\Models\Tiket;
use App\Services\PenyewaanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    /**
     * Halaman beranda publik (tanpa login).
     * Menampilkan hero, ringkasan wisata, jam operasional, harga tiket aktif,
     * sorotan fasilitas & wahana, serta ringkasan aula & penginapan.
     */
    public function index(): View
    {
        $tikets = Tiket::aktif()->orderBy('harga')->get();

        $profils = ProfilWisata::orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('kategori');

        $fasilitasSewa = FasilitasSewa::where('status_ketersediaan', 'tersedia')
            ->orderBy('jenis')
            ->orderBy('harga')
            ->get();

        // Ambil harga tiket berbayar terendah untuk sorotan kartu info (fallback Rp20.000)
        $tiketUtama = $tikets->firstWhere('harga', '>', 0) ?? $tikets->first();

        return view('welcome', compact('tikets', 'profils', 'fasilitasSewa', 'tiketUtama'));
    }

    /**
     * Halaman publik: Profil Wisata & Fasilitas Lengkap.
     * Menampilkan seluruh informasi wisata dikelompokkan berdasarkan kategori.
     */
    public function informasi(): View
    {
        $profils = ProfilWisata::orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('kategori');

        $fasilitasSewa = FasilitasSewa::where('status_ketersediaan', 'tersedia')
            ->orderBy('jenis')
            ->orderBy('harga')
            ->get();

        return view('public.informasi', compact('profils', 'fasilitasSewa'));
    }

    /**
     * Halaman publik: Fasilitas, Kolam Renang, Wahana, dan Katalog Aula/Penginapan.
     */
    public function fasilitas(): View
    {
        $profils = ProfilWisata::whereIn('kategori', ['fasilitas', 'wahana'])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('kategori');

        $fasilitasSewa = FasilitasSewa::where('status_ketersediaan', 'tersedia')
            ->orderBy('jenis')
            ->orderBy('harga')
            ->get();

        return view('public.fasilitas', compact('profils', 'fasilitasSewa'));
    }

    /**
     * Halaman publik: Daftar Tiket Masuk (hanya tiket berstatus aktif).
     */
    public function tiketInfo(): View
    {
        $tikets = Tiket::aktif()->orderBy('harga')->get();

        $ketentuanTiket = ProfilWisata::kategori('info_lain')
            ->orderBy('urutan')
            ->get();

        return view('public.tiket', compact('tikets', 'ketentuanTiket'));
    }

    /**
     * Halaman publik: Daftar Aula & Penginapan dengan filter jenis dan harga.
     * Dapat diakses tanpa login maupun oleh pengunjung, kasir, owner, dan admin.
     */
    public function sewaIndex(Request $request): View
    {
        $query = FasilitasSewa::query();

        // Pencarian berdasarkan nama atau fasilitas
        if ($request->filled('search')) {
            [$pattern, $escape] = self::polaLikeAman(trim($request->search));
            $query->where(function ($q) use ($pattern, $escape) {
                $q->whereRaw("nama LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw("fasilitas LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        // Filter jenis (aula / penginapan)
        if ($request->filled('jenis') && in_array($request->jenis, ['aula', 'penginapan'], true)) {
            $query->where('jenis', $request->jenis);
        }

        // Filter rentang harga minimum
        if ($request->filled('harga_min') && is_numeric($request->harga_min) && (float) $request->harga_min >= 0) {
            $query->where('harga', '>=', (float) $request->harga_min);
        }

        // Filter rentang harga maksimum
        if ($request->filled('harga_max') && is_numeric($request->harga_max) && (float) $request->harga_max >= 0) {
            $query->where('harga', '<=', (float) $request->harga_max);
        }

        // Pengurutan harga atau default
        match ($request->urutkan) {
            'harga_asc' => $query->orderBy('harga'),
            'harga_desc' => $query->orderByDesc('harga'),
            default => $query->orderBy('status_ketersediaan')->orderBy('jenis')->orderBy('harga'),
        };

        $fasilitasSewa = $query->paginate(9)->withQueryString();
        $totalAula = FasilitasSewa::jenis('aula')->count();
        $totalPenginapan = FasilitasSewa::jenis('penginapan')->count();

        return view('public.sewa.index', compact('fasilitasSewa', 'totalAula', 'totalPenginapan'));
    }

    /**
     * Halaman publik: Detail satu Aula atau Penginapan beserta kalender tanggal terisi.
     */
    public function sewaShow(FasilitasSewa $fasilitasSewa, PenyewaanService $penyewaanService): View
    {
        $jadwalTerisi = $penyewaanService->jadwalTerisi($fasilitasSewa->id);
        $tanggalTerisi = $penyewaanService->daftarTanggalTerisi($fasilitasSewa->id);

        // Rekomendasi aula/penginapan lain
        $lainnya = FasilitasSewa::where('id', '!=', $fasilitasSewa->id)
            ->orderBy('jenis')
            ->orderBy('harga')
            ->take(3)
            ->get();

        return view('public.sewa.show', compact('fasilitasSewa', 'jadwalTerisi', 'tanggalTerisi', 'lainnya'));
    }
}
