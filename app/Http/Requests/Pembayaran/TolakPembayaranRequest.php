<?php

namespace App\Http\Requests\Pembayaran;

use Illuminate\Foundation\Http\FormRequest;

class TolakPembayaranRequest extends FormRequest
{
    /**
     * Hanya Admin dan Kasir yang berhak menolak pembayaran.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isKasir());
    }

    /**
     * Catatan alasan penolakan wajib diisi agar pengunjung dapat memperbaiki unggahan bukti.
     */
    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan' => 'catatan penolakan',
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required' => 'Catatan alasan penolakan wajib diisi agar pengunjung mengetahui penyebabnya.',
            'catatan.min' => 'Catatan penolakan minimal 5 karakter.',
        ];
    }
}
