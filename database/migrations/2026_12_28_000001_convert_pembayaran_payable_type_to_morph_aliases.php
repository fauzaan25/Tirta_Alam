<?php

use App\Models\PembelianTiket;
use App\Models\Penyewaan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ubah nilai payable_type FQCN menjadi alias morph map ("tiket"/"sewa").
     */
    public function up(): void
    {
        DB::table('pembayaran')
            ->where('payable_type', PembelianTiket::class)
            ->update(['payable_type' => 'tiket']);

        DB::table('pembayaran')
            ->where('payable_type', Penyewaan::class)
            ->update(['payable_type' => 'sewa']);
    }

    /**
     * Kembalikan alias morph map menjadi FQCN.
     */
    public function down(): void
    {
        DB::table('pembayaran')
            ->where('payable_type', 'tiket')
            ->update(['payable_type' => PembelianTiket::class]);

        DB::table('pembayaran')
            ->where('payable_type', 'sewa')
            ->update(['payable_type' => Penyewaan::class]);
    }
};
