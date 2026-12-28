<?php

namespace App\Console\Commands;

use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('booking:kedaluwarsa')]
#[Description('Membatalkan booking tiket dan penyewaan berstatus menunggu lebih dari 24 jam yang belum memiliki pembayaran diverifikasi.')]
class BatalkanBookingKedaluwarsaCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $batasWaktu = now()->subHours(24);

        $tiketDibatalkan = $this->batalkanTiket($batasWaktu);
        $sewaDibatalkan = $this->batalkanSewa($batasWaktu);

        $this->info("Booking kedaluwarsa dibatalkan: {$tiketDibatalkan} tiket, {$sewaDibatalkan} penyewaan.");

        return self::SUCCESS;
    }

    private function batalkanTiket(\DateTimeInterface $batasWaktu): int
    {
        $total = 0;

        PembelianTiket::query()
            ->where('status', 'menunggu')
            ->where('created_at', '<', $batasWaktu)
            ->whereDoesntHave('pembayarans', fn ($q) => $q->where('status', 'diverifikasi'))
            ->select('id')
            ->chunkById(100, function ($rows) use (&$total, $batasWaktu) {
                $total += DB::transaction(function () use ($rows, $batasWaktu) {
                    // Re-check ulang di dalam transaksi agar tidak membatalkan pesanan
                    // yang baru saja dibayar/diverifikasi secara bersamaan.
                    return PembelianTiket::query()
                        ->whereIn('id', $rows->pluck('id'))
                        ->where('status', 'menunggu')
                        ->where('created_at', '<', $batasWaktu)
                        ->whereDoesntHave('pembayarans', fn ($q) => $q->where('status', 'diverifikasi'))
                        ->update(['status' => 'dibatalkan', 'updated_at' => now()]);
                });
            });

        return $total;
    }

    private function batalkanSewa(\DateTimeInterface $batasWaktu): int
    {
        $total = 0;

        Penyewaan::query()
            ->where('status', 'menunggu')
            ->where('created_at', '<', $batasWaktu)
            ->whereDoesntHave('pembayarans', fn ($q) => $q->where('status', 'diverifikasi'))
            ->select('id')
            ->chunkById(100, function ($rows) use (&$total, $batasWaktu) {
                $total += DB::transaction(function () use ($rows, $batasWaktu) {
                    return Penyewaan::query()
                        ->whereIn('id', $rows->pluck('id'))
                        ->where('status', 'menunggu')
                        ->where('created_at', '<', $batasWaktu)
                        ->whereDoesntHave('pembayarans', fn ($q) => $q->where('status', 'diverifikasi'))
                        ->update(['status' => 'dibatalkan', 'updated_at' => now()]);
                });
            });

        return $total;
    }
}
