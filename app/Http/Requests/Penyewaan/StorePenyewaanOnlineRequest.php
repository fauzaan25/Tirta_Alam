<?php

namespace App\Http\Requests\Penyewaan;

use Illuminate\Foundation\Http\FormRequest;

class StorePenyewaanOnlineRequest extends FormRequest
{
    /**
     * Hanya Pengunjung yang berhak mengajukan penyewaan online.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPengunjung() ?? false;
    }

    /**
     * Aturan validasi pengajuan penyewaan online oleh pengunjung.
     */
    public function rules(): array
    {
        return [
            'nama_penyewa' => ['required', 'string', 'max:255'],
            'no_telepon' => ['required', 'string', 'min:8', 'max:20'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_penyewa' => 'nama penyewa',
            'no_telepon' => 'nomor telepon',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
