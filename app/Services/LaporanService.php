<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LaporanService
{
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
    public function getRingkasan(array $filters): array
    {
        $tiketQuery = PembelianTiket::query()
            ->whereIn('status', ['terverifikasi', 'selesai']);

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
            ->whereIn('status', ['terkonfirmasi', 'selesai']);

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

        $tikets = PembelianTiket::query()
            ->whereIn('status', ['terverifikasi', 'selesai'])
            ->whereYear('tanggal_kunjungan', $tahun)
            ->get(['tanggal_kunjungan', 'jumlah', 'total_harga']);

        foreach ($tikets as $t) {
            $bulan = (int) $t->tanggal_kunjungan->month;
            $pengunjungPerBulan[$bulan] += (int) $t->jumlah;
            $pendapatanPerBulan[$bulan] += (float) $t->total_harga;
        }

        $sewas = Penyewaan::query()
            ->whereIn('status', ['terkonfirmasi', 'selesai'])
            ->whereYear('tanggal_mulai', $tahun)
            ->get(['tanggal_mulai', 'total_harga']);

        foreach ($sewas as $s) {
            $bulan = (int) $s->tanggal_mulai->month;
            $pendapatanPerBulan[$bulan] += (float) $s->total_harga;
        }

        return [
            'tahun' => $tahun,
            'labels' => $labels,
            'pengunjung' => array_values($pengunjungPerBulan),
            'pendapatan' => array_values($pendapatanPerBulan),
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
     * Rekap pengunjung per tanggal (diambil dari jumlah tiket pada tabel pembelian_tiket).
     * Secara default mengecualikan tiket berstatus dibatalkan kecuali difilter khusus.
     */
    private function dataPengunjungPerTanggal(array $filters): Collection
    {
        $query = PembelianTiket::query()->orderByDesc('tanggal_kunjungan');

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
            ->groupBy(fn (PembelianTiket $item) => $item->tanggal_kunjungan->format('Y-m-d'))
            ->map(function (Collection $grup, string $tanggal) {
                return [
                    'tanggal' => $tanggal,
                    'jumlah_transaksi' => $grup->count(),
                    'pengunjung_online' => (int) $grup->where('sumber', 'online')->sum('jumlah'),
                    'pengunjung_loket' => (int) $grup->where('sumber', 'loket')->sum('jumlah'),
                    'total_pengunjung' => (int) $grup->sum('jumlah'),
                    'total_nilai' => (float) $grup->sum('total_harga'),
                ];
            })
            ->sortKeysDesc()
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
            $query->whereHasMorph('payable', [PembelianTiket::class], function ($q) use ($filters) {
                $q->where('tiket_id', $filters['tiket_id']);
            });
        }

        return $query->get();
    }
}
