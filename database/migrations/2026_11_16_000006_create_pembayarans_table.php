<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel pembayaran.
     */
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            // Polymorphic relation ke pembelian_tiket atau penyewaan
            $table->morphs('payable');
            $table->enum('metode', ['transfer_bank', 'qris', 'tunai'])->default('transfer_bank')->index();
            $table->decimal('jumlah', 12, 2);
            $table->dateTime('tanggal_bayar')->index();
            $table->string('bukti_pembayaran')->nullable(); // Path file bukti transfer/struk, nullable jika tunai di loket
            $table->enum('status', ['menunggu', 'diverifikasi', 'ditolak'])->default('menunggu')->index();
            $table->text('catatan')->nullable(); // Alasan jika ditolak atau catatan kasir
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('user')->nullOnDelete(); // ID kasir/admin yang memverifikasi
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
