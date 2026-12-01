<?php

namespace App\Http\Requests\Masyarakat;

use App\Models\Laporan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePeninjauanUlangRequest extends FormRequest
{
    /**
     * Pastikan hanya pemilik laporan ber-role masyarakat yang dapat mengajukan peninjauan ulang.
     */
    public function authorize(): bool
    {
        $laporan = $this->route('laporan');

        return $laporan instanceof Laporan
            && ($this->user()?->can('requestPeninjauan', $laporan) ?? false);
    }

    /**
     * Aturan validasi permohonan peninjauan ulang laporan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'alasan_peninjauan' => ['required', 'string', 'min:10', 'max:2000'],
            'bukti_peninjauan' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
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
            'alasan_peninjauan.required' => 'Alasan peninjauan ulang wajib diisi.',
            'alasan_peninjauan.min' => 'Alasan peninjauan ulang minimal 10 karakter agar petugas memahami keluhan Anda.',
            'alasan_peninjauan.max' => 'Alasan peninjauan ulang maksimal 2000 karakter.',
            'bukti_peninjauan.image' => 'Bukti lampiran harus berupa file gambar.',
            'bukti_peninjauan.mimes' => 'Format foto bukti yang didukung hanya JPG atau PNG.',
            'bukti_peninjauan.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ];
    }
}
