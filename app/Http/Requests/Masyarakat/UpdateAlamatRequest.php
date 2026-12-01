<?php

namespace App\Http\Requests\Masyarakat;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAlamatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasRole(\App\Enums\RoleName::MASYARAKAT->value) ?? false);
    }

    /**
     * Aturan validasi alamat & wilayah RT/RW (FR-PRO-03).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'alamat' => ['required', 'string', 'max:255'],
            'rt_id' => ['required', 'integer', Rule::exists('wilayah', 'id')->where('tipe', 'rt')],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'rt_id.required' => 'Pilih wilayah RT tujuan.',
            'rt_id.exists' => 'Wilayah RT yang dipilih tidak valid.',
        ];
    }
}
