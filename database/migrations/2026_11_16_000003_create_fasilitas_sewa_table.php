<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel fasilitas_sewa.
     */
    public function up(): void
    {
        Schema::create('fasilitas_sewa', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['aula', 'penginapan'])->index();
            $table->string('nama');
            $table->text('fasilitas'); // Deskripsi detail kelengkapan fasilitas
            $table->decimal('harga', 12, 2); // Tarif sewa per hari
            $table->enum('status_ketersediaan', ['tersedia', 'tidak_tersedia'])->default('tersedia')->index();
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('fasilitas_sewa');
    }
};

