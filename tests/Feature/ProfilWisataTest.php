<?php

namespace Tests\Feature;

use App\Models\ProfilWisata;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilWisataTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $owner;

    protected User $kasir;

    protected User $pengunjung;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Test']);
        $this->owner = User::factory()->create(['role' => 'owner', 'nama' => 'Owner Test']);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'nama' => 'Kasir Test']);
        $this->pengunjung = User::factory()->create(['role' => 'pengunjung', 'nama' => 'Pengunjung Test']);
    }

    public function test_admin_can_view_profil_wisata_list_with_add_button(): void
    {
        ProfilWisata::create([
            'judul' => 'Kolam Mata Air Alami',
            'isi' => 'Air jernih pegunungan.',
            'kategori' => 'fasilitas',
            'urutan' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get('/profil-wisata');

        $response->assertStatus(200);
        $response->assertSee('Kolam Mata Air Alami');
        $response->assertSee('Tambah Informasi Baru');
    }

    public function test_owner_and_kasir_can_view_profil_wisata_in_read_only_mode(): void
    {
        ProfilWisata::create([
            'judul' => 'Wahana Flying Fox',
            'isi' => 'Meluncur di udara.',
            'kategori' => 'wahana',
            'urutan' => 1,
        ]);

        foreach ([$this->owner, $this->kasir] as $user) {
            $response = $this->actingAs($user)->get('/profil-wisata');
            $response->assertStatus(200);
            $response->assertSee('Wahana Flying Fox');
            $response->assertSee('Mode Lihat Saja (Read-Only)');
            $response->assertDontSee('Tambah Informasi Baru');
        }
    }

    public function test_pengunjung_is_forbidden_from_dashboard_profil_wisata(): void
    {
        $this->actingAs($this->pengunjung)->get('/profil-wisata')->assertStatus(403);
    }

    public function test_admin_can_create_profil_wisata_with_image_upload(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('kolam.jpg', 800, 600);

        $response = $this->actingAs($this->admin)->post('/profil-wisata', [
            'judul' => 'Kolam Balita Ramah Anak',
            'isi' => 'Kolam dangkal aman untuk balita.',
            'kategori' => 'fasilitas',
            'urutan' => 5,
            'gambar' => $file,
        ]);

        $response->assertRedirect(route('profil-wisata.index'));

        $profil = ProfilWisata::where('judul', 'Kolam Balita Ramah Anak')->first();
        $this->assertNotNull($profil);
        $this->assertNotNull($profil->gambar);
        Storage::disk('public')->assertExists($profil->gambar);
    }

    public function test_admin_can_update_and_replace_image_in_profil_wisata(): void
    {
        Storage::fake('public');

        $oldPath = UploadedFile::fake()->image('lama.jpg')->store('profil-wisata', 'public');

        $profil = ProfilWisata::create([
            'judul' => 'Judul Lama',
            'isi' => 'Isi lama.',
            'kategori' => 'profil',
            'gambar' => $oldPath,
            'urutan' => 1,
        ]);

        $newFile = UploadedFile::fake()->image('baru.png');

        $response = $this->actingAs($this->admin)->put("/profil-wisata/{$profil->id}", [
            'judul' => 'Judul Baru',
            'isi' => 'Isi baru diperbarui.',
            'kategori' => 'wahana',
            'urutan' => 2,
            'gambar' => $newFile,
        ]);

        $response->assertRedirect(route('profil-wisata.index'));

        $profil->refresh();
        $this->assertEquals('Judul Baru', $profil->judul);
        $this->assertEquals('wahana', $profil->kategori);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($profil->gambar);
    }

    public function test_admin_can_delete_profil_wisata_and_its_image(): void
    {
        Storage::fake('public');

        $imagePath = UploadedFile::fake()->image('hapus.jpg')->store('profil-wisata', 'public');

        $profil = ProfilWisata::create([
            'judul' => 'Konten Dihapus',
            'isi' => 'Akan dihapus.',
            'kategori' => 'info_lain',
            'gambar' => $imagePath,
            'urutan' => 10,
        ]);

        $response = $this->actingAs($this->admin)->delete("/profil-wisata/{$profil->id}");

        $response->assertRedirect(route('profil-wisata.index'));
        $this->assertDatabaseMissing('profil_wisata', ['id' => $profil->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_owner_and_kasir_cannot_mutate_profil_wisata(): void
    {
        $profil = ProfilWisata::create([
            'judul' => 'Data Dilindungi',
            'isi' => 'Tidak boleh diubah selain admin.',
            'kategori' => 'profil',
            'urutan' => 1,
        ]);

        foreach ([$this->owner, $this->kasir, $this->pengunjung] as $user) {
            $this->actingAs($user)->get('/profil-wisata/create')->assertStatus(403);
            $this->actingAs($user)->post('/profil-wisata', [
                'judul' => 'Ilegal',
                'isi' => 'Tidak sah',
                'kategori' => 'profil',
            ])->assertStatus(403);
            $this->actingAs($user)->get("/profil-wisata/{$profil->id}/edit")->assertStatus(403);
            $this->actingAs($user)->put("/profil-wisata/{$profil->id}", [
                'judul' => 'Diubah Ilegal',
                'isi' => 'Tidak sah',
                'kategori' => 'profil',
            ])->assertStatus(403);
            $this->actingAs($user)->delete("/profil-wisata/{$profil->id}")->assertStatus(403);
        }

        $this->assertDatabaseHas('profil_wisata', ['id' => $profil->id, 'judul' => 'Data Dilindungi']);
    }
}
