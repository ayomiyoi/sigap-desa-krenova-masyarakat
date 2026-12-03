<?php

namespace App\Http\Requests\Masyarakat;

use App\Enums\RoleName;
use App\Models\Warga;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasRole(RoleName::MASYARAKAT->value) ?? false);
    }

    /**
     * Normalisasi nomor telepon ke format internasional sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('no_hp')) {
            $raw = (string) $this->input('no_hp');
            $normalized = PhoneNumber::normalize($raw);
            // Nomor tidak valid dipertahankan agar aturan regex menampilkan pesan kesalahan.
            $this->merge(['no_hp' => $normalized !== '' ? $normalized : $raw]);
        }
    }

    /**
     * Aturan validasi data diri warga (FR-PRO-01) — NIK 16 digit & unik, plus data akun.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $wargaId = $user?->warga?->id;

        return [
            // FR-PRO-01 — Data akun & kontak
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'no_hp' => ['nullable', 'string', 'max:16', 'regex:/^\+[1-9][0-9]{6,14}$/'],

            // FR-PRO-01 — Data diri (NIK 16 digit & unik)
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, \Closure $fail) use ($wargaId): void {
                    $exists = Warga::query()
                        ->where('nik_hash', hash('sha256', (string) $value))
                        ->when($wargaId !== null, fn ($query) => $query->where('id', '!=', $wargaId))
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
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'nik.required' => 'NIK warga wajib diisi (16 digit).',
            'nik.digits' => 'NIK warga harus terdiri dari 16 digit.',
            'nama_lengkap.required' => 'Nama lengkap warga wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'status_keluarga.required' => 'Status perkawinan wajib dipilih.',
            'no_hp.regex' => 'Format nomor telepon tidak valid. Pilih kode negara lalu masukkan nomor tanpa awalan 0.',
        ];
    }
}
