<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'max:32'],
            'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surat,id'],
            'rt_id' => ['nullable', 'integer', 'exists:wilayah,id'],
        ];
    }
}
