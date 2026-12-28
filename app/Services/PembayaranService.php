<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PembayaranService
{
    /**
     * Disk penyimpanan privat untuk file bukti pembayaran.
     */
    public const STORAGE_DISK = 'local';

    /**
     * Folder penyimpanan file bukti pembayaran di dalam disk privat.
     */
    public const STORAGE_FOLDER = 'bukti-pembayaran';

    /**
     * Menyimpan unggahan bukti pembayaran dari pengunjung dengan nama file acak (UUID).
     * Status awal pembayaran: "menunggu".
     */
    public function buatPembayaranOnline(
        PembelianTiket|Penyewaan $payable,
        string $metode,
        UploadedFile $fileBukti,
        ?string $catatan = null
    ): Pembayaran {
        // Generate nama file acak agar tidak dapat ditebak dan menghindari bentrok nama file
        $ekstensi = strtolower($fileBukti->extension() ?: $fileBukti->getClientOriginalExtension());
        $namaAcak = Str::uuid()->toString() . '.' . $ekstensi;
        $path = $fileBukti->storeAs(self::STORAGE_FOLDER, $namaAcak, self::STORAGE_DISK);

        try {
            return DB::transaction(function () use ($payable, $metode, $path, $catatan) {
                return $payable->pembayarans()->create([
                    'metode' => $metode,
                    'jumlah' => (float) $payable->total_harga,
                    'tanggal_bayar' => now(),
                    'bukti_pembayaran' => $path,
                    'status' => 'menunggu',
                    'catatan' => $catatan ? trim($catatan) : null,
                    'diverifikasi_oleh' => null,
                ]);
            });
        } catch (\Throwable $e) {
            // Hapus file jika penyimpanan ke database gagal agar tidak meninggalkan file yatim
            Storage::disk(self::STORAGE_DISK)->delete($path);
            throw $e;
        }
    }

    /**
     * Mencatat pembayaran tunai langsung oleh kasir/admin (tanpa bukti)
     * dengan status langsung "diverifikasi" dan memperbarui status transaksi terkait.
     */
    public function catatPembayaranTunai(
        PembelianTiket|Penyewaan $payable,
        User $petugas,
        ?string $catatan = null
    ): Pembayaran {
        return DB::transaction(function () use ($payable, $petugas, $catatan) {
            $pembayaran = $payable->pembayarans()->create([
                'metode' => 'tunai',
                'jumlah' => (float) $payable->total_harga,
                'tanggal_bayar' => now(),
                'bukti_pembayaran' => null,
                'status' => 'diverifikasi',
                'catatan' => $catatan ? trim($catatan) : 'Pembayaran tunai langsung di loket.',
                'diverifikasi_oleh' => $petugas->id,
            ]);

            $this->sinkronkanStatusTerverifikasi($payable);

            return $pembayaran;
        });
    }

    /**
     * Memverifikasi pembayaran masuk dan secara otomatis mengubah status
     * transaksi pembelian tiket (terverifikasi) atau penyewaan (terkonfirmasi) dalam DB transaction.
     */
    public function verifikasi(
        Pembayaran $pembayaran,
        User $petugas,
        ?string $catatan = null
    ): Pembayaran {
        return DB::transaction(function () use ($pembayaran, $petugas, $catatan) {
            $pembayaran->update([
                'status' => 'diverifikasi',
                'catatan' => $catatan !== null && trim($catatan) !== ''
                    ? trim($catatan)
                    : $pembayaran->catatan,
                'diverifikasi_oleh' => $petugas->id,
            ]);

            $payable = $pembayaran->payable()->first();
            if ($payable instanceof PembelianTiket || $payable instanceof Penyewaan) {
                $this->sinkronkanStatusTerverifikasi($payable);
            }

            return $pembayaran->fresh(['payable', 'petugasVerifikasi']);
        });
    }

    /**
     * Menolak pembayaran dengan catatan alasan penolakan dalam DB transaction.
     * Transaksi terkait tetap berstatus "menunggu" agar pengunjung dapat mengunggah ulang bukti.
     */
    public function tolak(
        Pembayaran $pembayaran,
        User $petugas,
        string $catatan
    ): Pembayaran {
        return DB::transaction(function () use ($pembayaran, $petugas, $catatan) {
            $pembayaran->update([
                'status' => 'ditolak',
                'catatan' => trim($catatan),
                'diverifikasi_oleh' => $petugas->id,
            ]);

            return $pembayaran->fresh(['payable', 'petugasVerifikasi']);
        });
    }

    /**
     * Menghapus catatan pembayaran beserta file bukti dari storage privat (khusus Admin).
     */
    public function hapus(Pembayaran $pembayaran): void
    {
        $pathBukti = $pembayaran->bukti_pembayaran;

        DB::transaction(function () use ($pembayaran) {
            $pembayaran->delete();
        });

        if ($pathBukti && Storage::disk(self::STORAGE_DISK)->exists($pathBukti)) {
            Storage::disk(self::STORAGE_DISK)->delete($pathBukti);
        }
    }

    /**
     * Memperbarui status transaksi pembelian tiket atau penyewaan saat pembayaran diverifikasi.
     */
    private function sinkronkanStatusTerverifikasi(PembelianTiket|Penyewaan $payable): void
    {
        if ($payable instanceof PembelianTiket && $payable->status === 'menunggu') {
            $payable->update(['status' => 'terverifikasi']);
        } elseif ($payable instanceof Penyewaan && $payable->status === 'menunggu') {
            $payable->update(['status' => 'terkonfirmasi']);
        }
    }
}
