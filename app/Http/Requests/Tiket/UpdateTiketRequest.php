<?php

namespace App\Http\Requests\Tiket;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTiketRequest extends FormRequest
{
    /**
     * Hanya Admin yang berhak mengubah data tiket.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Normalisasi nilai checkbox status aktif sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'aktif' => $this->boolean('aktif'),
        ]);
    }

    /**
     * Aturan validasi ubah tiket.
     */
    public function rules(): array
    {
        return [
            'nama_tiket' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'keterangan' => ['nullable', 'string'],
            'aktif' => ['boolean'],
        ];
    }

    /**
     * Label atribut berbahasa Indonesia.
     */
    public function attributes(): array
    {
        return [
            'nama_tiket' => 'nama tiket',
            'harga' => 'harga tiket',
            'keterangan' => 'keterangan',
            'aktif' => 'status aktif',
        ];
    }
}
