<?php

namespace Database\Seeders;

use App\Models\Tiket;
use Illuminate\Database\Seeder;

class TiketSeeder extends Seeder
{
    /**
     * Tambahkan / perbarui data Paket Outbound pada tabel tiket tanpa mengubah data tiket lama.
     */
    public function run(): void
    {
        $paketOutbound = [
            [
                'nama_tiket' => 'Paket Outbound Anak',
                'harga' => 160000.00,
                'aktif' => true,
                'keterangan' => 'Minimal 40 orang. Termasuk: Snack Pagi, Makan Siang, Ice Breaking, Kora-Kora, Sepeda Air, Kereta Api, Terapi Ikan, Tangkap Ikan, Ontang-Anting, Free Ban, Free Aula. Pacu Adrenalin: Jaring Laba-laba, Lorong Hamster, Rayap Militer, Jembatan Goyang, Jembatan Bambu, Flying Fox, Menyusuri Sungai (Air Terjun).',
            ],
            [
                'nama_tiket' => 'Paket Outbound Dewasa',
                'harga' => 170000.00,
                'aktif' => true,
                'keterangan' => 'Minimal 40 orang. Termasuk: Coffee Break, Makan Siang Prasmanan, Free Aula, Ice Breaking, Fun Games, Tangkap Ikan. Pacu Adrenalin: Jembatan Goyang, Jembatan Elvis, Flying Fox, Ontang-Anting, Kora-Kora, Terapi Ikan, Perahu/Sepeda Air, Ke Air Terjun.',
            ],
            [
                'nama_tiket' => 'Paket Menginap & Outbound',
                'harga' => 280000.00,
                'aktif' => true,
                'keterangan' => 'Minimal 40 orang. Termasuk fasilitas menginap, kegiatan Outbound, Makan 3x (Makan Siang, Makan Malam, Makan Pagi), dan Snack 1x.',
            ],
        ];

        foreach ($paketOutbound as $paket) {
            Tiket::updateOrCreate(
                ['nama_tiket' => $paket['nama_tiket']],
                [
                    'harga' => $paket['harga'],
                    'keterangan' => $paket['keterangan'],
                    'aktif' => $paket['aktif'],
                ]
            );
        }
    }
}
