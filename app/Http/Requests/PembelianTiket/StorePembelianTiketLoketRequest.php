<?php

namespace App\Http\Requests\PembelianTiket;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePembelianTiketLoketRequest extends FormRequest
{
    /**
     * Hanya Admin dan Kasir yang berhak menginput transaksi loket (walk-in).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isKasir());
    }

    /**
     * Aturan validasi transaksi tiket loket (tanpa akun pengunjung).
     * - Nama pembeli wajib diisi
     * - Tiket wajib aktif
     * - Jumlah minimal 1
     * - Tanggal kunjungan tidak boleh sebelum hari ini (kemarin)
     */
    public function rules(): array
    {
        return [
            'nama_pembeli' => ['required', 'string', 'max:255'],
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
            'nama_pembeli' => 'nama pembeli',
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
