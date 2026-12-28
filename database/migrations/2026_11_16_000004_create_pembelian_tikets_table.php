<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel pembelian_tiket.
     */
    public function up(): void
    {
        Schema::create('pembelian_tiket', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tiket', 50)->unique();
            $table->foreignId('user_id')->nullable()->constrained('user')->nullOnDelete(); // Nullable untuk pengunjung loket (walk-in)
            $table->string('nama_pembeli');
            $table->foreignId('tiket_id')->constrained('tiket')->cascadeOnDelete();
            $table->unsignedInteger('jumlah'); // Jumlah tiket = jumlah pengunjung untuk laporan
            $table->decimal('total_harga', 12, 2);
            $table->date('tanggal_kunjungan')->index();
            $table->enum('sumber', ['online', 'loket'])->default('online')->index();
            $table->enum('status', ['menunggu', 'terverifikasi', 'selesai', 'dibatalkan'])->default('menunggu')->index();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('user')->nullOnDelete(); // ID kasir/admin yang menginput transaksi walk-in
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembelian_tiket');
    }
};
