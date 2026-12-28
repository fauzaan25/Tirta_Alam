<?php

namespace App\Http\Requests\Pembayaran;

use Illuminate\Foundation\Http\FormRequest;

class StorePembayaranOnlineRequest extends FormRequest
{
    /**
     * Hanya Pengunjung yang mengunggah bukti pembayaran online.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPengunjung() ?? false;
    }

    /**
     * Validasi metode pembayaran dan file bukti (JPG/PNG/PDF, maks. 2 MB).
     */
    public function rules(): array
    {
        return [
            'metode' => ['required', 'in:transfer_bank,qris'],
            'bukti_pembayaran' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'metode' => 'metode pembayaran',
            'bukti_pembayaran' => 'bukti pembayaran',
            'catatan' => 'catatan pengirim',
        ];
    }

    public function messages(): array
    {
        return [
            'bukti_pembayaran.required' => 'Bukti pembayaran wajib diunggah.',
            'bukti_pembayaran.mimes' => 'Format bukti pembayaran harus berupa JPG, JPEG, PNG, atau PDF.',
            'bukti_pembayaran.max' => 'Ukuran file bukti pembayaran maksimal 2 MB.',
        ];
    }
}
