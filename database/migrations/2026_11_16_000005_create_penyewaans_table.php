<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel penyewaan.
     */
    public function up(): void
    {
        Schema::create('penyewaan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_sewa', 50)->unique();
            $table->foreignId('user_id')->nullable()->constrained('user')->nullOnDelete();
            $table->foreignId('fasilitas_sewa_id')->constrained('fasilitas_sewa')->cascadeOnDelete();
            $table->string('nama_penyewa');
            $table->string('no_telepon', 20);
            $table->date('tanggal_mulai')->index();
            $table->date('tanggal_selesai')->index();
            $table->decimal('total_harga', 12, 2);
            $table->enum('sumber', ['online', 'loket'])->default('online')->index();
            $table->enum('status', ['menunggu', 'terkonfirmasi', 'selesai', 'dibatalkan'])->default('menunggu')->index();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('user')->nullOnDelete(); // ID kasir/admin yang menginput transaksi langsung
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('penyewaan');
    }
};
