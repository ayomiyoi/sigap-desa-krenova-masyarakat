<?php

namespace App\Http\Requests\Masyarakat;

use App\Enums\RoleName;
use App\Models\Warga;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnggotaKeluargaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasRole(RoleName::MASYARAKAT->value) ?? false);
    }

    /**
     * Aturan validasi anggota keluarga (FR-PRO-02) — nama, NIK 16 digit, hubungan.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $anggota = $this->route('anggota');

        $ignoreId = $anggota instanceof Warga ? $anggota->id : null;

        return [
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId): void {
                    $exists = Warga::query()
                        ->where('nik_hash', hash('sha256', (string) $value))
                        ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($exists) {
                        $fail('NIK tersebut sudah terdaftar.');

                        return;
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
            'alamat' => ['nullable', 'string', 'max:255'],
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
            'nik.required' => 'NIK anggota keluarga wajib diisi (16 digit).',
            'nik.digits' => 'NIK anggota keluarga harus terdiri dari 16 digit.',
            'nama_lengkap.required' => 'Nama lengkap anggota keluarga wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin anggota keluarga wajib dipilih.',
            'tanggal_lahir.required' => 'Tanggal lahir anggota keluarga wajib diisi.',
            'status_keluarga.required' => 'Status hubungan keluarga wajib dipilih.',
        ];
    }
}
