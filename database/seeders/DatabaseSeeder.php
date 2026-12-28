<?php

namespace Database\Seeders;

use App\Models\FasilitasSewa;
use App\Models\ProfilWisata;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Jalankan seed basis data aplikasi Tirta Alam.
     */
    public function run(): void
    {
        // =====================================================================
        // 1. Akun Pengguna (Admin, Owner, Kasir, dan Pengunjung)
        // Password default semua akun: "password"
        // =====================================================================

        // Akun demo dengan kata sandi lemah hanya dibuat untuk lingkungan local/testing.
        // Di production (APP_ENV=production), buat akun admin awal secara manual lewat Tinker/CLI.
        if (app()->environment('local', 'testing')) {
            // 1 Admin
            User::updateOrCreate(
                ['email' => 'admin@tirtaalam.com'],
                [
                    'nama' => 'Administrator Tirta Alam',
                    'no_telepon' => '081234567890',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                    'email_verified_at' => now(),
                ]
            );

            // 1 Owner (Read-Only)
            User::updateOrCreate(
                ['email' => 'owner@tirtaalam.com'],
                [
                    'nama' => 'Owner Tirta Alam',
                    'no_telepon' => '081234567891',
                    'password' => Hash::make('password'),
                    'role' => 'owner',
                    'email_verified_at' => now(),
                ]
            );

            // 1 Kasir (Loket Fisik & Verifikasi Pembayaran)
            User::updateOrCreate(
                ['email' => 'kasir@tirtaalam.com'],
                [
                    'nama' => 'Kasir Loket Utama',
                    'no_telepon' => '081234567892',
                    'password' => Hash::make('password'),
                    'role' => 'kasir',
                    'email_verified_at' => now(),
                ]
            );

            // 2 Pengunjung
            User::updateOrCreate(
                ['email' => 'budi@gmail.com'],
                [
                    'nama' => 'Budi Santoso',
                    'no_telepon' => '081298765431',
                    'password' => Hash::make('password'),
                    'role' => 'pengunjung',
                    'email_verified_at' => now(),
                ]
            );

            User::updateOrCreate(
                ['email' => 'siti@gmail.com'],
                [
                    'nama' => 'Siti Rahmawati',
                    'no_telepon' => '081298765432',
                    'password' => Hash::make('password'),
                    'role' => 'pengunjung',
                    'email_verified_at' => now(),
                ]
            );
        }

        // =====================================================================
        // 2. Master Tiket Masuk (3 Jenis Tiket)
        // =====================================================================

        Tiket::updateOrCreate(
            ['nama_tiket' => 'Tiket Masuk Reguler (Dewasa/Anak)'],
            [
                'harga' => 20000.00,
                'keterangan' => 'Tiket masuk utama per orang (usia di atas 3 tahun). Sudah termasuk asuransi perlindungan pengunjung dan akses bebas ke 4 kolam renang alami.',
                'aktif' => true,
            ]
        );

        Tiket::updateOrCreate(
            ['nama_tiket' => 'Tiket Anak (< 3 Tahun)'],
            [
                'harga' => 0.00,
                'keterangan' => 'Tiket masuk gratis bagi balita di bawah usia 3 tahun, sudah termasuk premi asuransi perlindungan pengunjung.',
                'aktif' => true,
            ]
        );

        Tiket::updateOrCreate(
            ['nama_tiket' => 'Tiket Rombongan (Min. 20 Orang)'],
            [
                'harga' => 18000.00,
                'keterangan' => 'Harga khusus rombongan sekolah, instansi, atau komunitas keluarga besar (minimal pemesanan 20 tiket).',
                'aktif' => true,
            ]
        );

        // Paket Outbound (3 Paket Tambahan)
        $this->call(TiketSeeder::class);

        // =====================================================================
        // 3. Fasilitas Sewa (2 Aula & 3 Penginapan)
        // =====================================================================

        // 2 Aula
        FasilitasSewa::updateOrCreate(
            ['nama' => 'Aula Utama Bale Tirta'],
            [
                'jenis' => 'aula',
                'fasilitas' => 'Kapasitas 150-200 orang, panggung mini, sound system standar + 2 mic wireless, 100 kursi lipat, proyektor LCD, toilet dekat aula, kipas angin blower.',
                'harga' => 1500000.00,
                'status_ketersediaan' => 'tersedia',
            ]
        );

        FasilitasSewa::updateOrCreate(
            ['nama' => 'Aula Gazebo Alam Serbaguna'],
            [
                'jenis' => 'aula',
                'fasilitas' => 'Kapasitas 50-80 orang, nuansa terbuka bambu alami yang asri, karpet lesehan & meja rendah, portable speaker + mic, colokan listrik memadai, dekat kolam utama.',
                'harga' => 800000.00,
                'status_ketersediaan' => 'tersedia',
            ]
        );

        // 3 Penginapan
        FasilitasSewa::updateOrCreate(
            ['nama' => 'Villa Mata Air (Family Cottage)'],
            [
                'jenis' => 'penginapan',
                'fasilitas' => 'Kapasitas 6-8 orang, 2 kamar tidur (King bed & twin bed), AC, ruang keluarga luas, TV LED, dispenser air galon, kamar mandi air hangat (water heater), teras view langsung ke kolam renang.',
                'harga' => 750000.00,
                'status_ketersediaan' => 'tersedia',
            ]
        );

        FasilitasSewa::updateOrCreate(
            ['nama' => 'Pondok Tirta 1 (Standard Room)'],
            [
                'jenis' => 'penginapan',
                'fasilitas' => 'Kapasitas 2-3 orang, 1 Queen Bed, AC pendingin ruangan, TV, kamar mandi dalam, perlengkapan mandi dasar, teras santai depan kamar.',
                'harga' => 350000.00,
                'status_ketersediaan' => 'tersedia',
            ]
        );

        FasilitasSewa::updateOrCreate(
            ['nama' => 'Pondok Tirta 2 (Deluxe Room)'],
            [
                'jenis' => 'penginapan',
                'fasilitas' => 'Kapasitas 3-4 orang, 1 King Bed + 1 Single Bed, AC, Smart TV, Wi-Fi gratis, kamar mandi shower air hangat, teko listrik pembuat teh/kopi, sarapan pagi ringan.',
                'harga' => 450000.00,
                'status_ketersediaan' => 'tersedia',
            ]
        );

        // =====================================================================
        // 4. Profil Wisata Tirta Alam
        // =====================================================================

        $profilData = [
            // Kategori: Profil
            [
                'judul' => 'Tentang Taman Wisata Tirta Alam',
                'isi' => 'Taman Wisata Tirta Alam merupakan destinasi wisata rekreasi keluarga yang terletak di Sagalaherang, Subang, Jawa Barat. Menawarkan suasana alam pegunungan yang asri dan sejuk dengan keunggulan 4 kolam renang yang airnya bersumber langsung dari mata air alami tanpa kaporit.',
                'kategori' => 'profil',
                'gambar' => null,
                'urutan' => 1,
            ],
            [
                'judul' => 'Jam Operasional Wisata',
                'isi' => 'Taman Wisata Tirta Alam buka setiap hari (Senin s/d Minggu serta Hari Libur Nasional) mulai pukul 08.00 WIB hingga 17.00 WIB. Pelayanan loket tiket fisik di lokasi ditutup pukul 16.30 WIB.',
                'kategori' => 'profil',
                'gambar' => null,
                'urutan' => 2,
            ],

            // Kategori: Fasilitas
            [
                'judul' => '4 Kolam Renang Mata Air Alami',
                'isi' => 'Menyediakan 4 area kolam renang untuk berbagai rentang usia: kolam balita ramah anak, kolam anak dengan perosotan air mini, kolam keluarga santai, dan kolam dewasa. Air kolam murni berasal dari mata air alami pegunungan yang jernih, menyegarkan, dan bebas bau kaporit.',
                'kategori' => 'fasilitas',
                'gambar' => null,
                'urutan' => 3,
            ],
            [
                'judul' => 'Gazebo & Area Santai Keluarga',
                'isi' => 'Tersedia puluhan gazebo teduh dan tempat duduk santai di bawah rindangnya pepohonan alami di sekeliling area kolam renang untuk beristirahat dan berkumpul bersama keluarga.',
                'kategori' => 'fasilitas',
                'gambar' => null,
                'urutan' => 4,
            ],
            [
                'judul' => 'Kantin & Wisata Kuliner',
                'isi' => 'Menyajikan aneka menu makanan khas Sunda dan nusantara, jajanan ringan, serta minuman hangat dan dingin dengan harga terjangkau di area kantin yang bersih dan tertata rapi.',
                'kategori' => 'fasilitas',
                'gambar' => null,
                'urutan' => 5,
            ],
            [
                'judul' => 'Aula Acara & Penginapan Sejuk',
                'isi' => 'Menyediakan aula serbaguna untuk kebutuhan acara rombongan, reuni, gathering komunitas atau instansi, serta kamar penginapan bernuansa alam untuk pengunjung yang ingin bermalam.',
                'kategori' => 'fasilitas',
                'gambar' => null,
                'urutan' => 6,
            ],

            // Kategori: Wahana
            [
                'judul' => 'Sepeda Air & Perahu Dayung',
                'isi' => 'Sensasi mengayuh sepeda air bebek dan perahu dayung santai mengitari danau buatan dengan latar pemandangan alam yang indah.',
                'kategori' => 'wahana',
                'gambar' => null,
                'urutan' => 7,
            ],
            [
                'judul' => 'Kereta Mini Keliling Taman',
                'isi' => 'Wahana rekreasi ramah anak berupa kereta mini yang membawa anak-anak dan keluarga berkeliling menikmati sudut-sudut taman yang asri.',
                'kategori' => 'wahana',
                'gambar' => null,
                'urutan' => 8,
            ],
            [
                'judul' => 'Gajah Terbang & Kora-kora',
                'isi' => 'Wahana permainan putar gajah terbang yang menyenangkan untuk anak-anak, serta perahu ayun kora-kora yang menantang adrenalin pengunjung remaja dan dewasa.',
                'kategori' => 'wahana',
                'gambar' => null,
                'urutan' => 9,
            ],
            [
                'judul' => 'Terapi Ikan Alami',
                'isi' => 'Kolam khusus terapi ikan Garra Rufa untuk membersihkan sel-sel kulit mati pada kaki secara alami sekaligus memberikan efek relaksasi yang menenangkan.',
                'kategori' => 'wahana',
                'gambar' => null,
                'urutan' => 10,
            ],
            [
                'judul' => 'Flying Fox Meluncur di Udara',
                'isi' => 'Wahana luncur gantung flying fox melintasi area hijau taman dengan standar pengaman tali ganda dan dipandu oleh petugas terlatih.',
                'kategori' => 'wahana',
                'gambar' => null,
                'urutan' => 11,
            ],
            [
                'judul' => 'Sepeda Gantung Onta',
                'isi' => 'Wahana sepeda tali gantung unik berkarakter onta yang meluncur di atas ketinggian lintasan dengan latar pemandangan taman Tirta Alam yang memukau.',
                'kategori' => 'wahana',
                'gambar' => null,
                'urutan' => 12,
            ],

            // Kategori: Info Lain
            [
                'judul' => 'Ketentuan Tiket & Asuransi',
                'isi' => 'Tiket masuk Rp20.000 per orang sudah mencakup premi asuransi perlindungan keselamatan pengunjung. Anak di bawah usia 3 tahun gratis. Tiket berlaku untuk satu kali masuk di hari yang sama.',
                'kategori' => 'info_lain',
                'gambar' => null,
                'urutan' => 13,
            ],
            [
                'judul' => 'Rekening Resmi Transfer Pembayaran',
                'isi' => 'Pembayaran pesanan online dapat ditransfer melalui: Bank BRI No. Rek: 0123-01-000456-50-8 a.n. Taman Wisata Tirta Alam | Bank BCA No. Rek: 7890-123-456 a.n. Tirta Alam Subang. Bukti transfer wajib diunggah untuk verifikasi oleh kasir.',
                'kategori' => 'info_lain',
                'gambar' => null,
                'urutan' => 14,
            ],
        ];

        foreach ($profilData as $data) {
            ProfilWisata::updateOrCreate(
                ['judul' => $data['judul']],
                $data
            );
        }
    }
}
