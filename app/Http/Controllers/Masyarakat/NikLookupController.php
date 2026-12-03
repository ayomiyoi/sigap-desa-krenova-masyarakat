<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Warga;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NikLookupController extends Controller
{
    /**
     * FR-10 — Cari data warga berdasarkan NIK untuk autofill formulir.
     *
     * Pencarian dibatasi pada warga milik akun yang login atau anggota keluarga yang sama
     * agar NIK tidak dapat dipakai untuk enumerasi data orang lain.
     */
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()?->hasRole(RoleName::MASYARAKAT->value), 403);

        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        $user = $request->user();
        $user->loadMissing('warga');

        $warga = Warga::query()
            ->where('nik_hash', hash('sha256', (string) $validated['nik']))
            ->first();

        $notFound = [
            'found' => false,
            'message' => 'NIK tidak ditemukan pada data kependudukan Anda. Isi data secara manual atau lengkapi profil terlebih dahulu.',
        ];

        if (! $warga) {
            return response()->json($notFound);
        }

        $ownerWarga = $user->warga;
        $isOwn = (int) $warga->user_id === (int) $user->id
            || ($ownerWarga && (int) $warga->id === (int) $ownerWarga->id);
        $isFamily = $ownerWarga
            && filled($ownerWarga->keluarga_id)
            && (int) $warga->keluarga_id === (int) $ownerWarga->keluarga_id;

        if (! $isOwn && ! $isFamily) {
            // Tetap 200 + pesan umum agar keberadaan NIK orang lain tidak dapat ditebak.
            return response()->json($notFound);
        }

        $warga->loadMissing('rt');

        return response()->json([
            'found' => true,
            'data' => [
                'nama' => (string) $warga->nama_lengkap,
                'tempat_lahir' => (string) ($warga->tempat_lahir ?? ''),
                'tanggal_lahir' => $warga->tanggal_lahir?->format('Y-m-d') ?? '',
                'jenis_kelamin' => (string) ($warga->jenis_kelamin ?? ''),
                'agama' => (string) ($warga->agama ?? ''),
                'pekerjaan' => (string) ($warga->pekerjaan ?? ''),
                'alamat' => (string) ($warga->alamat ?? ''),
                'rt_id' => $warga->rt_id,
                'rt_nama' => $warga->rt?->nama,
            ],
        ]);
    }
}
