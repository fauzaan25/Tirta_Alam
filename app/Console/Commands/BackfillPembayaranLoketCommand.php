<?php

namespace App\Console\Commands;

use App\Services\PembayaranLoketBackfillService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pembayaran:backfill-loket')]
#[Description('Mengisi catatan pembayaran tunai yang belum tercatat untuk transaksi loket lama (idempoten).')]
class BackfillPembayaranLoketCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PembayaranLoketBackfillService $service): int
    {
        $dibuat = $service->jalankan();

        $this->info("Backfill pembayaran loket selesai. {$dibuat} catatan pembayaran baru ditambahkan.");

        return self::SUCCESS;
    }
}
