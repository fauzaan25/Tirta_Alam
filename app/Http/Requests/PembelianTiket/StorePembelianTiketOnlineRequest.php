<?php

namespace App\Http\Requests\PembelianTiket;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePembelianTiketOnlineRequest extends FormRequest
{
    /**
     * Hanya pengguna dengan role pengunjung yang berhak membeli tiket online.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPengunjung() ?? false;
    }

    /**
     * Aturan validasi pembelian tiket online oleh pengunjung.
     * - Tiket wajib ada dan berstatus aktif
     * - Jumlah minimal 1
     * - Tanggal kunjungan tidak boleh sebelum hari ini (kemarin)
     */
    public function rules(): array
    {
        return [
            'tiket_id' => [
                'required',
                'integer',
                Rule::exists('tiket', 'id')->where(fn ($query) => $query->where('aktif', true)),
            ],
            'jumlah' => ['required', 'integer', 'min:1', 'max:500'],
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tiket_id' => 'jenis tiket',
            'jumlah' => 'jumlah tiket',
            'tanggal_kunjungan' => 'tanggal kunjungan',
        ];
    }

    public function messages(): array
    {
        return [
            'tiket_id.exists' => 'Jenis tiket yang dipilih tidak tersedia atau sedang tidak aktif.',
            'jumlah.min' => 'Jumlah tiket minimal 1 orang.',
            'tanggal_kunjungan.after_or_equal' => 'Tanggal kunjungan tidak boleh sebelum hari ini (kemarin).',
        ];
    }
}
