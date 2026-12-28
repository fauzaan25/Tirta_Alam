<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel profil_wisata.
     */
    public function up(): void
    {
        Schema::create('profil_wisata', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->text('isi');
            $table->enum('kategori', ['profil', 'fasilitas', 'wahana', 'info_lain'])->index();
            $table->string('gambar')->nullable();
            $table->integer('urutan')->default(0)->index();
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('profil_wisata');
    }
};

