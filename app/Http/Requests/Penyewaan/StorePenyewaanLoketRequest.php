<?php

namespace App\Http\Requests\Penyewaan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePenyewaanLoketRequest extends FormRequest
{
    /**
     * Hanya Admin dan Kasir yang berhak menginput penyewaan langsung (loket).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isKasir());
    }

    /**
     * Aturan validasi penyewaan loket atas nama pengunjung datang langsung.
     */
    public function rules(): array
    {
        return [
            'fasilitas_sewa_id' => [
                'required',
                'integer',
                Rule::exists('fasilitas_sewa', 'id')->where(
                    fn ($query) => $query->where('status_ketersediaan', 'tersedia')
                ),
            ],
            'nama_penyewa' => ['required', 'string', 'max:255'],
            'no_telepon' => ['required', 'string', 'min:8', 'max:20'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }

    public function attributes(): array
    {
        return [
            'fasilitas_sewa_id' => 'aula / penginapan',
            'nama_penyewa' => 'nama penyewa',
            'no_telepon' => 'nomor telepon',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
        ];
    }

    public function messages(): array
    {
        return [
            'fasilitas_sewa_id.exists' => 'Aula atau penginapan yang dipilih sedang tidak tersedia.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
