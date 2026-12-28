<?php

use App\Services\PembayaranLoketBackfillService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Isi data pembayaran tunai untuk transaksi loket lama yang belum memiliki pembayaran sah.
     * Backfill bersifat idempoten dan tidak dibatalkan pada rollback (down no-op).
     */
    public function up(): void
    {
        app(PembayaranLoketBackfillService::class)->jalankan();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data pembayaran hasil backfill dipertahankan agar tidak menghapus riwayat keuangan.
    }
};
