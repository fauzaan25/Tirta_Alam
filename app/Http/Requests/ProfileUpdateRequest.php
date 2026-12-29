<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Persiapkan input sebelum validasi (kompatibilitas name <-> nama).
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('name') && ! $this->has('nama')) {
            $this->merge(['nama' => $this->name]);
        } elseif ($this->has('nama') && ! $this->has('name')) {
            $this->merge(['name' => $this->nama]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required_without:name', 'string', 'max:255'],
            'name' => ['required_without:nama', 'string', 'max:255'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap tidak boleh lebih dari 255 karakter.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
        ];
    }
}
