<?php

namespace App\Http\Requests\ProfilWisata;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfilWisataRequest extends FormRequest
{
    /**
     * Hanya Admin yang berhak mengubah konten profil wisata.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Aturan validasi ubah profil wisata.
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'kategori' => ['required', 'in:profil,fasilitas,wahana,info_lain'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * Label atribut berbahasa Indonesia.
     */
    public function attributes(): array
    {
        return [
            'judul' => 'judul',
            'isi' => 'isi konten',
            'kategori' => 'kategori',
            'gambar' => 'gambar',
            'urutan' => 'urutan tampil',
        ];
    }

    /**
     * Pesan error kustom berbahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'gambar.image' => 'File yang diunggah harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
