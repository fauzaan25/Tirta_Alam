<?php

namespace App\Http\Requests\Penyewaan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusPenyewaanRequest extends FormRequest
{
    /**
     * Hanya Admin dan Kasir yang berhak mengubah status penyewaan.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isKasir());
    }

    /**
     * Aturan validasi ubah status penyewaan.
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:menunggu,terkonfirmasi,selesai,dibatalkan'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'status penyewaan',
        ];
    }
}
