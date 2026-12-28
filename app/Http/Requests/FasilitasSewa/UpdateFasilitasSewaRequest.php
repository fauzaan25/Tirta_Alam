<?php

namespace App\Http\Requests\FasilitasSewa;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFasilitasSewaRequest extends FormRequest
{
    /**
     * Hanya Admin yang berhak mengubah data fasilitas sewa (aula/penginapan).
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Aturan validasi ubah data aula/penginapan.
     */
    public function rules(): array
    {
        return [
            'jenis' => ['required', 'in:aula,penginapan'],
            'nama' => ['required', 'string', 'max:255'],
            'fasilitas' => ['required', 'string'],
            'harga' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'status_ketersediaan' => ['required', 'in:tersedia,tidak_tersedia'],
        ];
    }

    /**
     * Label atribut berbahasa Indonesia.
     */
    public function attributes(): array
    {
        return [
            'jenis' => 'jenis fasilitas',
            'nama' => 'nama aula / penginapan',
            'fasilitas' => 'kelengkapan fasilitas',
            'harga' => 'harga sewa per hari',
            'status_ketersediaan' => 'status ketersediaan',
        ];
    }
}
