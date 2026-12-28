<?php

namespace App\Services;

use App\Models\FasilitasSewa;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class PenyewaanService
{
    /**
     * Pesan penolakan standar ketika tanggal penyewaan bentrok.
     */
    public const PESAN_BENTROK = 'Fasilitas tidak tersedia pada tanggal tersebut, pilih tanggal lain.';

    /**
     * Memeriksa apakah rentang tanggal bentrok dengan penyewaan aktif
     * (status menunggu atau terkonfirmasi) pada fasilitas yang sama.
     */
    public function isBentrok(
        int $fasilitasSewaId,
        string $tanggalMulai,
        string $tanggalSelesai,
        ?int $abaikanPenyewaanId = null
    ): bool {
        return Penyewaan::bentrok(
            $fasilitasSewaId,
            $tanggalMulai,
            $tanggalSelesai,
            $abaikanPenyewaanId
        )->exists();
    }

    /**
     * Menghitung jumlah hari sewa secara inklusif (tanggal mulai s/d selesai + 1).
     * Contoh: 10 Des s/d 10 Des = 1 hari; 10 Des s/d 12 Des = 3 hari.
     */
    public function hitungJumlahHari(string $tanggalMulai, string $tanggalSelesai): int
    {
        $mulai = Carbon::parse($tanggalMulai)->startOfDay();
        $selesai = Carbon::parse($tanggalSelesai)->startOfDay();

        return (int) $mulai->diffInDays($selesai) + 1;
    }

    /**
     * Menghitung total biaya sewa (harga per hari x jumlah hari).
     */
    public function hitungTotalHarga(
        FasilitasSewa $fasilitasSewa,
        string $tanggalMulai,
        string $tanggalSelesai
    ): float {
        $jumlahHari = $this->hitungJumlahHari($tanggalMulai, $tanggalSelesai);

        return (float) $fasilitasSewa->harga * $jumlahHari;
    }

    /**
     * Mengambil daftar rentang jadwal yang sedang terisi (menunggu/terkonfirmasi)
     * mulai dari hari ini ke depan untuk satu fasilitas.
     */
    public function jadwalTerisi(int $fasilitasSewaId): Collection
    {
        return Penyewaan::query()
            ->where('fasilitas_sewa_id', $fasilitasSewaId)
            ->whereIn('status', ['menunggu', 'terkonfirmasi'])
            ->whereDate('tanggal_selesai', '>=', today()->toDateString())
            ->orderBy('tanggal_mulai')
            ->get(['id', 'tanggal_mulai', 'tanggal_selesai', 'status']);
    }

    /**
     * Mengubah daftar jadwal terisi menjadi array tanggal harian (Y-m-d)
     * agar mudah ditampilkan pada kalender ketersediaan.
     *
     * @return array<int, string>
     */
    public function daftarTanggalTerisi(int $fasilitasSewaId): array
    {
        $jadwal = $this->jadwalTerisi($fasilitasSewaId);
        $tanggalUnik = [];

        foreach ($jadwal as $item) {
            $periode = CarbonPeriod::create(
                $item->tanggal_mulai->toDateString(),
                $item->tanggal_selesai->toDateString()
            );

            foreach ($periode as $tanggal) {
                $tanggalUnik[$tanggal->toDateString()] = true;
            }
        }

        $hasil = array_keys($tanggalUnik);
        sort($hasil);

        return $hasil;
    }
}
