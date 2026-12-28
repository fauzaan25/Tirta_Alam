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
use InvalidArgumentException;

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
     *
     * @throws InvalidArgumentException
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
                /** @var PembelianTiket|Penyewaan $terkunci */
                $terkunci = $payable->newQuery()
                    ->lockForUpdate()
                    ->findOrFail($payable->getKey());

                if ($terkunci->status !== 'menunggu') {
                    throw new InvalidArgumentException(
                        'Transaksi ini tidak lagi berstatus menunggu pembayaran (status saat ini: ' . $terkunci->status_label . ').'
                    );
                }

                if (Pembayaran::queryUntukPayable($terkunci)->whereIn('status', ['menunggu', 'diverifikasi'])->exists()) {
                    throw new InvalidArgumentException('Bukti pembayaran sebelumnya masih dalam proses verifikasi atau sudah diverifikasi.');
                }

                return Pembayaran::create([
                    'payable_type' => $terkunci->getMorphClass(),
                    'payable_id' => $terkunci->getKey(),
                    'metode' => $metode,
                    'jumlah' => (float) $terkunci->total_harga,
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
     *
     * @throws InvalidArgumentException
     */
    public function catatPembayaranTunai(
        PembelianTiket|Penyewaan $payable,
        User $petugas,
        ?string $catatan = null
    ): Pembayaran {
        return DB::transaction(function () use ($payable, $petugas, $catatan) {
            /** @var PembelianTiket|Penyewaan $terkunci */
            $terkunci = $payable->newQuery()
                ->lockForUpdate()
                ->findOrFail($payable->getKey());

            if ($terkunci->status === 'dibatalkan') {
                throw new InvalidArgumentException('Transaksi yang dibatalkan tidak dapat dicatat pembayarannya.');
            }

            if (Pembayaran::queryUntukPayable($terkunci)->where('status', 'diverifikasi')->exists()) {
                throw new InvalidArgumentException('Transaksi tersebut sudah memiliki pembayaran yang diverifikasi.');
            }

            $pembayaran = Pembayaran::create([
                'payable_type' => $terkunci->getMorphClass(),
                'payable_id' => $terkunci->getKey(),
                'metode' => 'tunai',
                'jumlah' => (float) $terkunci->total_harga,
                'tanggal_bayar' => now(),
                'bukti_pembayaran' => null,
                'status' => 'diverifikasi',
                'catatan' => $catatan ? trim($catatan) : 'Pembayaran tunai langsung di loket.',
                'diverifikasi_oleh' => $petugas->id,
            ]);

            $this->sinkronkanStatusTerverifikasi($terkunci);
            $payable->setAttribute('status', $terkunci->status);

            return $pembayaran;
        });
    }

    /**
     * Memverifikasi pembayaran masuk dan secara otomatis mengubah status
     * transaksi pembelian tiket (terverifikasi) atau penyewaan (terkonfirmasi) dalam DB transaction.
     *
     * @throws InvalidArgumentException
     */
    public function verifikasi(
        Pembayaran $pembayaran,
        User $petugas,
        ?string $catatan = null
    ): Pembayaran {
        return DB::transaction(function () use ($pembayaran, $petugas, $catatan) {
            /** @var Pembayaran $terkunci */
            $terkunci = Pembayaran::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->getKey());

            if ($terkunci->status !== 'menunggu') {
                throw new InvalidArgumentException(
                    'Pembayaran ini sudah diproses sebelumnya (status: ' . $terkunci->status_label . ').'
                );
            }

            $payable = $terkunci->payable;
            if ($payable instanceof PembelianTiket || $payable instanceof Penyewaan) {
                $payable = $payable->newQuery()->lockForUpdate()->find($payable->getKey());
                if ($payable !== null && $payable->status === 'dibatalkan') {
                    throw new InvalidArgumentException('Pembayaran tidak dapat diverifikasi karena transaksi terkait telah dibatalkan.');
                }
            }

            $terkunci->update([
                'status' => 'diverifikasi',
                'catatan' => $catatan !== null && trim($catatan) !== ''
                    ? trim($catatan)
                    : $terkunci->catatan,
                'diverifikasi_oleh' => $petugas->id,
            ]);

            if ($payable instanceof PembelianTiket || $payable instanceof Penyewaan) {
                $this->sinkronkanStatusTerverifikasi($payable);
            }

            return $terkunci->fresh(['payable', 'petugasVerifikasi']);
        });
    }

    /**
     * Menolak pembayaran dengan catatan alasan penolakan dalam DB transaction.
     * Transaksi terkait tetap berstatus "menunggu" agar pengunjung dapat mengunggah ulang bukti.
     *
     * @throws InvalidArgumentException
     */
    public function tolak(
        Pembayaran $pembayaran,
        User $petugas,
        string $catatan
    ): Pembayaran {
        return DB::transaction(function () use ($pembayaran, $petugas, $catatan) {
            /** @var Pembayaran $terkunci */
            $terkunci = Pembayaran::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->getKey());

            if ($terkunci->status !== 'menunggu') {
                throw new InvalidArgumentException(
                    'Pembayaran ini sudah diproses sebelumnya (status: ' . $terkunci->status_label . ').'
                );
            }

            $terkunci->update([
                'status' => 'ditolak',
                'catatan' => trim($catatan),
                'diverifikasi_oleh' => $petugas->id,
            ]);

            return $terkunci->fresh(['payable', 'petugasVerifikasi']);
        });
    }

    /**
     * Menghapus catatan pembayaran beserta file bukti dari storage privat (khusus Admin).
     * Pembayaran berstatus "diverifikasi" tidak boleh dihapus secara mandiri.
     *
     * @throws InvalidArgumentException
     */
    public function hapus(Pembayaran $pembayaran): void
    {
        if ($pembayaran->status === 'diverifikasi') {
            throw new InvalidArgumentException('Pembayaran yang sudah diverifikasi tidak dapat dihapus secara mandiri.');
        }

        $pathBukti = $pembayaran->bukti_pembayaran;

        DB::transaction(function () use ($pembayaran) {
            Pembayaran::query()
                ->lockForUpdate()
                ->findOrFail($pembayaran->getKey())
                ->delete();
        });

        if ($pathBukti && Storage::disk(self::STORAGE_DISK)->exists($pathBukti)) {
            Storage::disk(self::STORAGE_DISK)->delete($pathBukti);
        }
    }

    /**
     * Menghapus seluruh catatan pembayaran dan file bukti milik satu transaksi
     * (dipanggil di dalam DB::transaction milik penghapusan transaksi induk).
     */
    public function hapusUntukTransaksi(PembelianTiket|Penyewaan $payable): void
    {
        $pembayarans = Pembayaran::queryUntukPayable($payable)
            ->lockForUpdate()
            ->get(['id', 'bukti_pembayaran']);

        if ($pembayarans->isEmpty()) {
            return;
        }

        Pembayaran::query()
            ->whereIn('id', $pembayarans->pluck('id'))
            ->delete();

        foreach ($pembayarans as $item) {
            if ($item->bukti_pembayaran) {
                Storage::disk(self::STORAGE_DISK)->delete($item->bukti_pembayaran);
            }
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
