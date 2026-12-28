<?php

namespace App\Http\Requests\Pembayaran;

use Illuminate\Foundation\Http\FormRequest;

class StorePembayaranTunaiRequest extends FormRequest
{
    /**
     * Hanya Admin dan Kasir yang berhak mencatat pembayaran tunai langsung di loket.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isKasir());
    }

    /**
     * Validasi target transaksi (tiket:<id> atau sewa:<id>) dan catatan opsional.
     */
    public function rules(): array
    {
        return [
            'payable_key' => ['required', 'string', 'regex:/^(tiket|sewa):\d+$/'],
            'catatan' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'payable_key' => 'transaksi tagihan',
            'catatan' => 'catatan pembayaran',
        ];
    }

    public function messages(): array
    {
        return [
            'payable_key.required' => 'Silakan pilih transaksi tiket atau penyewaan yang dibayar tunai.',
            'payable_key.regex' => 'Format transaksi yang dipilih tidak valid.',
        ];
    }
}
