<?php

namespace App\Http\Requests\Masyarakat;

use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasRole(RoleName::MASYARAKAT->value) ?? false);
    }

    /**
     * Aturan validasi ubah kata sandi (FR-PRO-04) — password lama, baru, konfirmasi.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    $fail('Kata sandi lama wajib diisi.');

                    return;
                }

                if (!\Illuminate\Support\Facades\Hash::check((string) $value, (string) $this->user()->password)) {
                    $fail('Kata sandi lama tidak cocok dengan akun ini.');

                    return;
                }
            }],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
            ],
            'password_confirmation' => ['required', 'string', 'same:password'],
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
            'current_password.required' => 'Kata sandi lama wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.regex' => 'Kata sandi baru harus kombinasi huruf dan angka.',
            'password_confirmation.required' => 'Konfirmasi kata sandi baru wajib diisi.',
            'password_confirmation.same' => 'Konfirmasi kata sandi baru tidak cocok dengan kata sandi baru.',
        ];
    }
}
