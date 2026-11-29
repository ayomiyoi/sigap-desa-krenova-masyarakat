<?php

namespace App\Http\Requests\Admin;

use App\Models\Warga;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WargaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public static function baseRules(?int $ignoreId = null): array
    {
        return [
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail) use ($ignoreId): void {
                    $exists = Warga::query()
                        ->where('nik_hash', hash('sha256', (string) $value))
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($exists) {
                        $fail('NIK tersebut sudah terdaftar.');
                    }
                },
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'agama' => ['nullable', 'string', 'max:32'],
            'pekerjaan' => ['nullable', 'string', 'max:64'],
            'status_keluarga' => ['required', Rule::in(['kepala_keluarga', 'istri', 'anak', 'lainnya'])],
            'status_kependudukan' => ['sometimes', Rule::in(['aktif', 'wafat', 'pindah'])],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'keluarga_id' => ['nullable', 'exists:keluarga,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('warga');
        $ignoreId = is_object($target) ? $target->id : (is_numeric($target) ? (int) $target : null);

        return self::baseRules($ignoreId);
    }
}
