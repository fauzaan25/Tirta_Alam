<?php

namespace App\Services;

use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use Illuminate\Support\Facades\DB;

class PembayaranLoketBackfillService
{
    /**
     * Menambahkan catatan pembayaran tunai (status diverifikasi) untuk transaksi loket lama
     * yang sudah lunas/terkonfirmasi tetapi belum memiliki baris pembayaran diverifikasi.
     * Idempoten: aman dijalankan berulang kali tanpa membuat data ganda.
     *
     * @return int Jumlah baris pembayaran baru yang dibuat.
     */
    public function jalankan(int $ukuranChunk = 200): int
    {
        $totalDibuat = 0;

        $totalDibuat += $this->backfillTiket($ukuranChunk);
        $totalDibuat += $this->backfillSewa($ukuranChunk);

        return $totalDibuat;
    }

    private function backfillTiket(int $ukuranChunk): int
    {
        return $this->backfillTabel(
            'pembelian_tiket',
            'tiket',
            PembelianTiket::class,
            ['terverifikasi', 'selesai'],
            'Backfill pembayaran tunai transaksi tiket loket lama.',
            $ukuranChunk
        );
    }

    private function backfillSewa(int $ukuranChunk): int
    {
        return $this->backfillTabel(
            'penyewaan',
            'sewa',
            Penyewaan::class,
            ['terkonfirmasi', 'selesai'],
            'Backfill pembayaran tunai transaksi sewa loket lama.',
            $ukuranChunk
        );
    }

    /**
     * @param  array<int, string>  $statusSah
     */
    private function backfillTabel(
        string $tabel,
        string $alias,
        string $fqcn,
        array $statusSah,
        string $catatanBackfill,
        int $ukuranChunk
    ): int {
        $jumlah = 0;

        DB::table($tabel)
            ->where('sumber', 'loket')
            ->whereIn('status', $statusSah)
            ->whereNotExists(function ($q) use ($tabel, $alias, $fqcn) {
                $q->select(DB::raw(1))
                    ->from('pembayaran')
                    ->whereColumn('pembayaran.payable_id', $tabel . '.id')
                    ->whereIn('pembayaran.payable_type', [$alias, $fqcn])
                    ->where('pembayaran.status', 'diverifikasi');
            })
            ->select(['id', 'total_harga', 'created_at', 'updated_at', 'dibuat_oleh'])
            ->chunkById($ukuranChunk, function ($rows) use (&$jumlah, $tabel, $alias, $fqcn, $catatanBackfill) {
                $jumlah += DB::transaction(function () use ($rows, $tabel, $alias, $fqcn, $catatanBackfill) {
                    $dibuat = 0;

                    foreach ($rows as $row) {
                        // Re-check di dalam transaksi agar aman bila dipanggil paralel
                        $sudahAda = DB::table('pembayaran')
                            ->where('payable_id', $row->id)
                            ->whereIn('payable_type', [$alias, $fqcn])
                            ->where('status', 'diverifikasi')
                            ->lockForUpdate()
                            ->exists();

                        if ($sudahAda) {
                            continue;
                        }

                        $diverifikasiOleh = $row->dibuat_oleh
                            && DB::table('user')->where('id', $row->dibuat_oleh)->exists()
                            ? $row->dibuat_oleh
                            : null;

                        DB::table('pembayaran')->insert([
                            'payable_type' => $alias,
                            'payable_id' => $row->id,
                            'metode' => 'tunai',
                            'jumlah' => $row->total_harga,
                            'tanggal_bayar' => $row->created_at ?? now(),
                            'bukti_pembayaran' => null,
                            'status' => 'diverifikasi',
                            'catatan' => $catatanBackfill,
                            'diverifikasi_oleh' => $diverifikasiOleh,
                            'created_at' => $row->created_at ?? now(),
                            'updated_at' => $row->updated_at ?? now(),
                        ]);

                        $dibuat++;
                    }

                    return $dibuat;
                });
            }, 'id');

        return $jumlah;
    }
}
