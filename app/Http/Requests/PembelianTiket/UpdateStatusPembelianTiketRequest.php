<?php

namespace App\Http\Requests\PembelianTiket;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusPembelianTiketRequest extends FormRequest
{
    /**
     * Hanya Admin dan Kasir yang berhak memverifikasi / mengubah status pembelian tiket.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isKasir());
    }

    /**
     * Aturan validasi perubahan status pembelian tiket.
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:menunggu,terverifikasi,selesai,dibatalkan'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'status pembelian',
        ];
    }
}
