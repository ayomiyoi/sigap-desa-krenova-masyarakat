<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PengaturanDesaController extends Controller
{
    /**
     * Tampilkan halaman pengaturan identitas dan konfigurasi peta desa.
     */
    public function edit(): View
    {
        $pengaturan = Pengaturan::all()
            ->pluck('value', 'key')
            ->toArray();

        return view('admin.pengaturan.edit', [
            'pengaturan' => $pengaturan,
        ]);
    }

    /**
     * Simpan perubahan pengaturan identitas desa, peta default, serta file logo & kop surat.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_desa' => ['required', 'string', 'max:100'],
            'kode_desa' => ['nullable', 'string', 'max:32'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'email_desa' => ['nullable', 'email', 'max:100'],
            'telepon_desa' => ['nullable', 'string', 'max:20'],
            'alamat_kantor' => ['nullable', 'string', 'max:255'],
            'koordinat_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'koordinat_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'zoom_default' => ['nullable', 'integer', 'between:1,20'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'kop_surat' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $textGroups = [
            'nama_desa' => 'identitas',
            'kode_desa' => 'identitas',
            'kecamatan' => 'identitas',
            'kabupaten' => 'identitas',
            'provinsi' => 'identitas',
            'kode_pos' => 'identitas',
            'email_desa' => 'identitas',
            'telepon_desa' => 'identitas',
            'alamat_kantor' => 'identitas',
            'koordinat_lat' => 'peta',
            'koordinat_lng' => 'peta',
            'zoom_default' => 'peta',
        ];

        foreach ($textGroups as $key => $group) {
            if ($request->exists($key) || array_key_exists($key, $validated)) {
                Pengaturan::setValue(
                    $key,
                    $validated[$key] ?? null,
                    'text',
                    $group
                );
            }
        }

        foreach (['logo', 'kop_surat'] as $fileKey) {
            if (! $request->hasFile($fileKey)) {
                continue;
            }

            $file = $request->file($fileKey);
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
            $filename = sprintf('%s-%d-%s.%s', $fileKey, time(), Str::lower(Str::random(4)), $ext);

            $oldPath = Pengaturan::query()->where('key', $fileKey)->value('value');
            $storedPath = Storage::disk('public')->putFileAs('pengaturan', $file, $filename);

            if ($oldPath && $oldPath !== $storedPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            Pengaturan::setValue($fileKey, $storedPath, 'file', 'media');
        }

        Cache::forget(Pengaturan::CACHE_KEY);

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('success', 'Pengaturan identitas desa berhasil disimpan.');
    }
}
