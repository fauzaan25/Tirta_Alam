<?php

namespace Tests\Feature;

use App\Models\FasilitasSewa;
use App\Models\ProfilWisata;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ProfilWisata::create([
            'judul' => 'Tentang Taman Wisata Tirta Alam',
            'isi' => 'Destinasi mata air alami pegunungan di Sagalaherang.',
            'kategori' => 'profil',
            'urutan' => 1,
        ]);

        ProfilWisata::create([
            'judul' => '4 Kolam Renang Mata Air Alami',
            'isi' => 'Kolam renang alami tanpa kaporit.',
            'kategori' => 'fasilitas',
            'urutan' => 2,
        ]);

        ProfilWisata::create([
            'judul' => 'Sepeda Air & Perahu Dayung',
            'isi' => 'Wahana air keluarga.',
            'kategori' => 'wahana',
            'urutan' => 3,
        ]);

        Tiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'harga' => 20000,
            'keterangan' => 'Sudah termasuk asuransi.',
            'aktif' => true,
        ]);

        Tiket::create([
            'nama_tiket' => 'Tiket Lama Nonaktif',
            'harga' => 15000,
            'keterangan' => 'Tidak lagi dijual.',
            'aktif' => false,
        ]);

        FasilitasSewa::create([
            'jenis' => 'aula',
            'nama' => 'Aula Utama Bale Tirta',
            'fasilitas' => 'Kapasitas 150 orang.',
            'harga' => 1500000,
            'status_ketersediaan' => 'tersedia',
        ]);
    }

    public function test_guest_can_view_public_home_page_with_dynamic_data(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Taman Wisata Tirta Alam');
        $response->assertSee('08.00 - 17.00');
        $response->assertSee('Rp20.000');
        $response->assertSee('Tiket Masuk Reguler');
        $response->assertDontSee('Tiket Lama Nonaktif');
        $response->assertSee('4 Kolam Renang Mata Air Alami');
    }

    public function test_guest_can_view_public_profil_and_informasi_page(): void
    {
        $response = $this->get('/informasi');

        $response->assertStatus(200);
        $response->assertSee('Tentang Taman Wisata Tirta Alam');
        $response->assertSee('4 Kolam Renang Mata Air Alami');
        $response->assertSee('Sepeda Air &amp; Perahu Dayung', false);
    }

    public function test_guest_can_view_public_fasilitas_page(): void
    {
        $response = $this->get('/fasilitas');

        $response->assertStatus(200);
        $response->assertSee('4 Kolam Renang Mata Air Alami');
        $response->assertSee('Aula Utama Bale Tirta');
    }

    public function test_public_tiket_page_only_shows_active_tikets(): void
    {
        $response = $this->get('/tiket-info');

        $response->assertStatus(200);
        $response->assertSee('Tiket Masuk Reguler');
        $response->assertSee('Rp20.000');
        $response->assertDontSee('Tiket Lama Nonaktif');
    }

    public function test_logged_in_pengunjung_can_view_all_public_pages(): void
    {
        $pengunjung = User::factory()->create(['role' => 'pengunjung']);

        $this->actingAs($pengunjung)->get('/')->assertStatus(200);
        $this->actingAs($pengunjung)->get('/informasi')->assertStatus(200);
        $this->actingAs($pengunjung)->get('/fasilitas')->assertStatus(200);
        $this->actingAs($pengunjung)->get('/tiket-info')->assertStatus(200);
    }
}
