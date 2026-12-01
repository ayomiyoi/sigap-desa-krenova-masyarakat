<?php

namespace App\Http\Requests\Masyarakat;

use App\Enums\RoleName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(RoleName::MASYARAKAT->value) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'kategori_id' => ['required', 'integer', 'exists:kategori_laporan,id'],
            'rt_id' => ['required', 'integer', 'exists:wilayah,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'alamat_lokasi' => ['nullable', 'string', 'max:255'],
            'foto' => ['required', 'array', 'min:1', 'max:5'],
            'foto.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul laporan wajib diisi.',
            'deskripsi.required' => 'Deskripsi masalah wajib diisi.',
            'kategori_id.required' => 'Pilih kategori laporan terlebih dahulu.',
            'kategori_id.exists' => 'Kategori laporan yang dipilih tidak valid.',
            'rt_id.required' => 'Pilih wilayah RT tujuan laporan.',
            'rt_id.exists' => 'Wilayah RT yang dipilih tidak valid.',
            'latitude.required' => 'Tentukan titik lokasi laporan pada peta.',
            'longitude.required' => 'Tentukan titik lokasi laporan pada peta.',
            'foto.required' => 'Minimal 1 foto bukti wajib diunggah.',
            'foto.min' => 'Minimal 1 foto bukti wajib diunggah.',
            'foto.max' => 'Maksimal 5 foto bukti yang dapat diunggah.',
            'foto.*.image' => 'Setiap berkas bukti harus berupa gambar.',
            'foto.*.mimes' => 'Format foto bukti harus JPG atau PNG.',
            'foto.*.max' => 'Ukuran setiap foto bukti maksimal 5 MB.',
        ];
    }
}
