<?php

namespace App\Services;

use App\Models\FasilitasSewa;
use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\ProfilWisata;
use App\Models\Tiket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanService
{
    /**
     * Status tiket yang dihitung sebagai pendapatan / kunjungan sah.
     *
     * @var array<int, string>
     */
    public const STATUS_TIKET_PENDAPATAN = ['terverifikasi', 'selesai'];

    /**
     * Status sewa yang dihitung sebagai pendapatan sah.
     *
     * @var array<int, string>
     */
    public const STATUS_SEWA_PENDAPATAN = ['terkonfirmasi', 'selesai'];

    /**
     * Daftar jenis laporan yang didukung pada modul KF-10.
     */
    public const JENIS_LIST = [
        'pembelian_tiket' => 'Laporan Pembelian Tiket',
        'pengunjung' => 'Laporan Pengunjung (Per Tanggal)',
        'penyewaan' => 'Laporan Penyewaan Aula & Penginapan',
        'pembayaran' => 'Laporan Pembayaran',
    ];

    /**
     * Menormalisasi parameter filter dari request.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function normalisasiFilter(array $input): array
    {
        $jenis = isset($input['jenis']) && array_key_exists($input['jenis'], self::JENIS_LIST)
            ? (string) $input['jenis']
            : 'pembelian_tiket';

        return [
            'jenis' => $jenis,
            'tanggal_mulai' => ! empty($input['tanggal_mulai']) ? (string) $input['tanggal_mulai'] : null,
            'tanggal_selesai' => ! empty($input['tanggal_selesai']) ? (string) $input['tanggal_selesai'] : null,
            'tiket_id' => ! empty($input['tiket_id']) ? (int) $input['tiket_id'] : null,
            'status' => ! empty($input['status']) ? (string) $input['status'] : null,
        ];
    }

    /**
     * Opsi status yang relevan sesuai jenis laporan yang sedang dipilih.
     *
     * @return array<string, string>
     */
    public function opsiStatus(string $jenis): array
    {
        return match ($jenis) {
            'pembelian_tiket', 'pengunjung' => [
                'menunggu' => 'Menunggu',
                'terverifikasi' => 'Terverifikasi / Lunas',
                'selesai' => 'Selesai / Terpakai',
                'dibatalkan' => 'Dibatalkan',
            ],
            'penyewaan' => [
                'menunggu' => 'Menunggu',
                'terkonfirmasi' => 'Terkonfirmasi',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
            ],
            'pembayaran' => [
                'menunggu' => 'Menunggu Verifikasi',
                'diverifikasi' => 'Diverifikasi',
                'ditolak' => 'Ditolak',
            ],
            default => [],
        };
    }

    /**
     * Menghitung 3 metrik ringkasan utama di atas tabel laporan:
     * - Total pendapatan terverifikasi (tiket terverifikasi/selesai + penyewaan terkonfirmasi/selesai)
     * - Total tiket terjual (jumlah pengunjung dari tiket terverifikasi/selesai)
     * - Jumlah penyewaan (penyewaan terkonfirmasi/selesai)
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, float|int>
     */
    public function getRingkasan(array $filters = []): array
    {
        $filters = array_merge($this->normalisasiFilter($filters), $filters);

        $tiketQuery = PembelianTiket::query()
            ->whereIn('status', self::STATUS_TIKET_PENDAPATAN);

        if ($filters['tanggal_mulai']) {
            $tiketQuery->whereDate('tanggal_kunjungan', '>=', $filters['tanggal_mulai']);
        }
        if ($filters['tanggal_selesai']) {
            $tiketQuery->whereDate('tanggal_kunjungan', '<=', $filters['tanggal_selesai']);
        }
        if ($filters['tiket_id']) {
            $tiketQuery->where('tiket_id', $filters['tiket_id']);
        }

        $sewaQuery = Penyewaan::query()
            ->whereIn('status', self::STATUS_SEWA_PENDAPATAN);

        if ($filters['tanggal_mulai']) {
            $sewaQuery->whereDate('tanggal_mulai', '>=', $filters['tanggal_mulai']);
        }
        if ($filters['tanggal_selesai']) {
            $sewaQuery->whereDate('tanggal_mulai', '<=', $filters['tanggal_selesai']);
        }

        $pendapatanTiket = (float) (clone $tiketQuery)->sum('total_harga');
        $totalTiketTerjual = (int) (clone $tiketQuery)->sum('jumlah');
        $pendapatanSewa = (float) (clone $sewaQuery)->sum('total_harga');
        $jumlahPenyewaan = (int) (clone $sewaQuery)->count();

        return [
            'total_pendapatan_terverifikasi' => $pendapatanTiket + $pendapatanSewa,
            'pendapatan_tiket' => $pendapatanTiket,
            'pendapatan_sewa' => $pendapatanSewa,
            'total_tiket_terjual' => $totalTiketTerjual,
            'jumlah_penyewaan' => $jumlahPenyewaan,
        ];
    }

    /**
     * Mengambil data detail laporan sesuai jenis & filter aktif.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getDataLaporan(array $filters): Collection
    {
        $filters = array_merge($this->normalisasiFilter($filters), $filters);

        return match ($filters['jenis']) {
            'pengunjung' => $this->dataPengunjungPerTanggal($filters),
            'penyewaan' => $this->dataPenyewaan($filters),
            'pembayaran' => $this->dataPembayaran($filters),
            default => $this->dataPembelianTiket($filters),
        };
    }

    /**
     * Menghasilkan data tabular (headings & rows) yang siap diekspor ke Excel.
     *
     * @param  array<string, mixed>  $filters
     * @return array{headings: array<int, string>, rows: array<int, array<int, mixed>>, judul: string}
     */
    public function getDataUntukEkspor(array $filters): array
    {
        $data = $this->getDataLaporan($filters);
        $jenis = $filters['jenis'];
        $judul = self::JENIS_LIST[$jenis] ?? 'Laporan';

        if ($jenis === 'pengunjung') {
            $headings = ['No', 'Tanggal Kunjungan', 'Jumlah Transaksi', 'Pengunjung Online', 'Pengunjung Loket', 'Total Pengunjung (Tiket)', 'Total Nilai Tiket (Rp)'];
            $rows = $data->values()->map(fn ($row, $i) => [
                $i + 1,
                Carbon::parse($row['tanggal'])->format('d/m/Y'),
                $row['jumlah_transaksi'],
                $row['pengunjung_online'],
                $row['pengunjung_loket'],
                $row['total_pengunjung'],
                (float) $row['total_nilai'],
            ])->all();
        } elseif ($jenis === 'penyewaan') {
            $headings = ['No', 'Kode Sewa', 'Nama Penyewa', 'No. Telepon', 'Aula / Penginapan', 'Tanggal Mulai', 'Tanggal Selesai', 'Durasi (Hari)', 'Sumber', 'Total Harga (Rp)', 'Status'];
            $rows = $data->values()->map(fn (Penyewaan $item, $i) => [
                $i + 1,
                $item->kode_sewa,
                $item->nama_penyewa,
                $item->no_telepon,
                $item->fasilitasSewa?->nama ?? '-',
                $item->tanggal_mulai->format('d/m/Y'),
                $item->tanggal_selesai->format('d/m/Y'),
                $item->jumlah_hari,
                strtoupper($item->sumber),
                (float) $item->total_harga,
                $item->status_label,
            ])->all();
        } elseif ($jenis === 'pembayaran') {
            $headings = ['No', 'Waktu Bayar', 'Kode Transaksi', 'Jenis Transaksi', 'Nama Pelanggan', 'Metode', 'Jumlah (Rp)', 'Status', 'Diverifikasi Oleh', 'Catatan'];
            $rows = $data->values()->map(fn (Pembayaran $item, $i) => [
                $i + 1,
                $item->tanggal_bayar ? $item->tanggal_bayar->format('d/m/Y H:i') : '-',
                $item->kode_transaksi,
                $item->jenis_transaksi,
                $item->nama_pelanggan,
                $item->metode_label,
                (float) $item->jumlah,
                $item->status_label,
                $item->petugasVerifikasi?->nama ?? '-',
                $item->catatan ?? '-',
            ])->all();
        } else {
            $headings = ['No', 'Kode Tiket', 'Tanggal Kunjungan', 'Nama Pembeli', 'Jenis Tiket', 'Sumber', 'Jumlah', 'Total Harga (Rp)', 'Status'];
            $rows = $data->values()->map(fn (PembelianTiket $item, $i) => [
                $i + 1,
                $item->kode_tiket,
                $item->tanggal_kunjungan->format('d/m/Y'),
                $item->nama_pembeli,
                $item->tiket?->nama_tiket ?? '-',
                strtoupper($item->sumber),
                $item->jumlah,
                (float) $item->total_harga,
                $item->status_label,
            ])->all();
        }

        if (empty($rows)) {
            $rows = [['Data tidak tersedia']];
        }

        return [
            'headings' => $headings,
            'rows' => $rows,
            'judul' => $judul,
        ];
    }

    /**
     * Statistik bulanan (Jan - Des) untuk grafik Chart.js di dashboard Admin/Owner/Kasir:
     * - Jumlah pengunjung per bulan (berdasarkan tiket terverifikasi/selesai)
     * - Pendapatan per bulan (tiket terverifikasi/selesai + penyewaan terkonfirmasi/selesai)
     *
     * @return array{tahun: int, labels: array<int, string>, pengunjung: array<int, int>, pendapatan: array<int, float>}
     */
    public function getStatistikBulanan(?int $tahun = null): array
    {
        $tahun = $tahun ?? (int) now()->year;
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $pengunjungPerBulan = array_fill(1, 12, 0);
        $pendapatanPerBulan = array_fill(1, 12, 0.0);

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $bulanTiketSql = $isSqlite
            ? "CAST(strftime('%m', tanggal_kunjungan) AS INTEGER)"
            : 'MONTH(tanggal_kunjungan)';
        $bulanSewaSql = $isSqlite
            ? "CAST(strftime('%m', tanggal_mulai) AS INTEGER)"
            : 'MONTH(tanggal_mulai)';

        $rekapTiket = PembelianTiket::query()
            ->whereIn('status', self::STATUS_TIKET_PENDAPATAN)
            ->whereYear('tanggal_kunjungan', $tahun)
            ->selectRaw("{$bulanTiketSql} as bulan, SUM(jumlah) as total_pengunjung, SUM(total_harga) as total_pendapatan")
            ->groupByRaw($bulanTiketSql)
            ->get();

        foreach ($rekapTiket as $row) {
            $bulan = (int) $row->bulan;
            if ($bulan >= 1 && $bulan <= 12) {
                $pengunjungPerBulan[$bulan] += (int) $row->total_pengunjung;
                $pendapatanPerBulan[$bulan] += (float) $row->total_pendapatan;
            }
        }

        $rekapSewa = Penyewaan::query()
            ->whereIn('status', self::STATUS_SEWA_PENDAPATAN)
            ->whereYear('tanggal_mulai', $tahun)
            ->selectRaw("{$bulanSewaSql} as bulan, SUM(total_harga) as total_pendapatan")
            ->groupByRaw($bulanSewaSql)
            ->get();

        foreach ($rekapSewa as $row) {
            $bulan = (int) $row->bulan;
            if ($bulan >= 1 && $bulan <= 12) {
                $pendapatanPerBulan[$bulan] += (float) $row->total_pendapatan;
            }
        }

        return [
            'tahun' => $tahun,
            'labels' => $labels,
            'pengunjung' => array_values($pengunjungPerBulan),
            'pendapatan' => array_values($pendapatanPerBulan),
        ];
    }

    /**
     * Menghitung KPI kartu dashboard per role (seluruh query berada di service ini,
     * bukan di template Blade). Angka pendapatan & kunjungan Owner memakai
     * definisi yang sama dengan LaporanService::getRingkasan().
     *
     * @return array<string, mixed>
     */
    public function getKpiDashboard(User $user): array
    {
        if ($user->isAdmin()) {
            $hargaTiketMinimum = Tiket::aktif()
                ->where('harga', '>', 0)
                ->min('harga');
            $hargaTiketMinimum = $hargaTiketMinimum !== null ? (float) $hargaTiketMinimum : null;

            $jumlahAula = (int) FasilitasSewa::jenis('aula')->count();
            $jumlahPenginapan = (int) FasilitasSewa::jenis('penginapan')->count();
            $jumlahFasilitasWisata = (int) ProfilWisata::where('kategori', 'fasilitas')->count();
            $jumlahWahana = (int) ProfilWisata::where('kategori', 'wahana')->count();

            return [
                'role' => 'admin',
                'total_pengguna' => (int) User::count(),
                'tiket_aktif' => (int) Tiket::aktif()->count(),
                'harga_tiket_minimum' => $hargaTiketMinimum,
                'label_harga_tiket' => $hargaTiketMinimum !== null
                    ? 'Rp' . number_format($hargaTiketMinimum, 0, ',', '.') . ' / orang (mulai dari)'
                    : 'Belum ada tiket berbayar aktif',
                'total_fasilitas_sewa' => (int) FasilitasSewa::count(),
                'jumlah_aula' => $jumlahAula,
                'jumlah_penginapan' => $jumlahPenginapan,
                'label_fasilitas_sewa' => "{$jumlahAula} Aula & {$jumlahPenginapan} Penginapan",
                'total_profil_wisata' => (int) ProfilWisata::count(),
                'jumlah_fasilitas_wisata' => $jumlahFasilitasWisata,
                'jumlah_wahana' => $jumlahWahana,
                'label_profil_wisata' => "{$jumlahFasilitasWisata} Fasilitas & {$jumlahWahana} Wahana",
            ];
        }

        if ($user->isOwner()) {
            $ringkasan = $this->getRingkasan([]);

            return [
                'role' => 'owner',
                'total_pengunjung' => $ringkasan['total_tiket_terjual'],
                'pendapatan_tiket' => $ringkasan['pendapatan_tiket'],
                'pendapatan_sewa' => $ringkasan['pendapatan_sewa'],
                'total_pendapatan' => $ringkasan['total_pendapatan_terverifikasi'],
                'penyewaan_aktif' => (int) Penyewaan::where('status', 'terkonfirmasi')->count(),
                'jumlah_penyewaan_lunas' => $ringkasan['jumlah_penyewaan'],
                'pembayaran_menunggu' => (int) Pembayaran::where('status', 'menunggu')->count(),
                'ringkasan' => $ringkasan,
            ];
        }

        $hargaTiketReguler = Tiket::aktif()
            ->where('harga', '>', 0)
            ->min('harga') ?? Tiket::aktif()->min('harga');
        $hargaTiketReguler = $hargaTiketReguler !== null ? (float) $hargaTiketReguler : null;

        return [
            'role' => $user->isKasir() ? 'kasir' : 'lainnya',
            'harga_tiket_reguler' => $hargaTiketReguler,
            'label_harga_tiket_reguler' => $hargaTiketReguler !== null
                ? 'Rp' . number_format($hargaTiketReguler, 0, ',', '.')
                : 'Belum diatur',
            'pembayaran_menunggu' => (int) Pembayaran::where('status', 'menunggu')->count(),
            'transaksi_loket_hari_ini' => (int) PembelianTiket::whereDate('created_at', today())
                ->where('sumber', 'loket')
                ->count(),
            'jam_layanan' => '08.00 - 16.30',
        ];
    }

    // =========================================================================
    // QUERY PER JENIS LAPORAN
    // =========================================================================

    private function dataPembelianTiket(array $filters): Collection
    {
        $query = PembelianTiket::with(['tiket', 'user', 'petugasKasir'])
            ->orderByDesc('tanggal_kunjungan')
            ->latest('id');

        if ($filters['tanggal_mulai']) {
            $query->whereDate('tanggal_kunjungan', '>=', $filters['tanggal_mulai']);
        }
        if ($filters['tanggal_selesai']) {
            $query->whereDate('tanggal_kunjungan', '<=', $filters['tanggal_selesai']);
        }
        if ($filters['tiket_id']) {
            $query->where('tiket_id', $filters['tiket_id']);
        }
        if ($filters['status'] && in_array($filters['status'], ['menunggu', 'terverifikasi', 'selesai', 'dibatalkan'], true)) {
            $query->where('status', $filters['status']);
        }

        return $query->get();
    }

    /**
     * Rekap pengunjung per tanggal (diambil dari jumlah tiket pada tabel pembelian_tiket)
     * menggunakan SQL GROUP BY agar efisien untuk data besar.
     * Secara default mengecualikan tiket berstatus dibatalkan kecuali difilter khusus.
     *
     * @param  array<string, mixed>  $filters
     */
    public function dataPengunjungPerTanggal(array $filters = []): Collection
    {
        $filters = array_merge($this->normalisasiFilter($filters), $filters);

        $query = PembelianTiket::query()
            ->select('tanggal_kunjungan as tanggal')
            ->selectRaw('COUNT(*) as jumlah_transaksi')
            ->selectRaw('SUM(CASE WHEN sumber = ? THEN jumlah ELSE 0 END) as pengunjung_online', ['online'])
            ->selectRaw('SUM(CASE WHEN sumber = ? THEN jumlah ELSE 0 END) as pengunjung_loket', ['loket'])
            ->selectRaw('SUM(jumlah) as total_pengunjung')
            ->selectRaw('SUM(total_harga) as total_nilai')
            ->groupBy('tanggal_kunjungan')
            ->orderByDesc('tanggal_kunjungan');

        if ($filters['tanggal_mulai']) {
            $query->whereDate('tanggal_kunjungan', '>=', $filters['tanggal_mulai']);
        }
        if ($filters['tanggal_selesai']) {
            $query->whereDate('tanggal_kunjungan', '<=', $filters['tanggal_selesai']);
        }
        if ($filters['tiket_id']) {
            $query->where('tiket_id', $filters['tiket_id']);
        }
        if ($filters['status'] && in_array($filters['status'], ['menunggu', 'terverifikasi', 'selesai', 'dibatalkan'], true)) {
            $query->where('status', $filters['status']);
        } else {
            $query->where('status', '!=', 'dibatalkan');
        }

        return $query->get()
            ->map(fn ($row) => [
                'tanggal' => Carbon::parse($row->getRawOriginal('tanggal') ?? $row->tanggal)->toDateString(),
                'jumlah_transaksi' => (int) $row->jumlah_transaksi,
                'pengunjung_online' => (int) $row->pengunjung_online,
                'pengunjung_loket' => (int) $row->pengunjung_loket,
                'total_pengunjung' => (int) $row->total_pengunjung,
                'total_nilai' => (float) $row->total_nilai,
            ])
            ->values();
    }

    private function dataPenyewaan(array $filters): Collection
    {
        $query = Penyewaan::with(['fasilitasSewa', 'user', 'petugasKasir'])
            ->orderByDesc('tanggal_mulai')
            ->latest('id');

        if ($filters['tanggal_mulai']) {
            $query->whereDate('tanggal_mulai', '>=', $filters['tanggal_mulai']);
        }
        if ($filters['tanggal_selesai']) {
            $query->whereDate('tanggal_mulai', '<=', $filters['tanggal_selesai']);
        }
        if ($filters['status'] && in_array($filters['status'], ['menunggu', 'terkonfirmasi', 'selesai', 'dibatalkan'], true)) {
            $query->where('status', $filters['status']);
        }

        return $query->get();
    }

    private function dataPembayaran(array $filters): Collection
    {
        $query = Pembayaran::with(['payable', 'petugasVerifikasi'])
            ->orderByDesc('tanggal_bayar')
            ->latest('id');

        if ($filters['tanggal_mulai']) {
            $query->whereDate('tanggal_bayar', '>=', $filters['tanggal_mulai']);
        }
        if ($filters['tanggal_selesai']) {
            $query->whereDate('tanggal_bayar', '<=', $filters['tanggal_selesai']);
        }
        if ($filters['status'] && in_array($filters['status'], ['menunggu', 'diverifikasi', 'ditolak'], true)) {
            $query->where('status', $filters['status']);
        }
        if ($filters['tiket_id']) {
            $query->whereIn('payable_type', ['tiket', PembelianTiket::class])
                ->whereIn('payable_id', PembelianTiket::query()
                    ->select('id')
                    ->where('tiket_id', $filters['tiket_id']));
        }

        return $query->get();
    }
}
