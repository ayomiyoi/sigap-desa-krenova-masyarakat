<?php

namespace App\Services;

use App\Enums\SuratStatus;
use App\Models\JenisSurat;
use App\Models\Surat;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class PengajuanSuratMasyarakatService
{
    /**
     * Normalisasi daftar persyaratan dokumen pada jenis surat.
     *
     * @return array<int, array{index: int, nama: string, wajib: bool}>
     */
    public function normalizePersyaratan(JenisSurat $jenis): array
    {
        $raw = is_array($jenis->persyaratan) ? $jenis->persyaratan : [];
        $items = [];
        $idx = 0;

        foreach ($raw as $entry) {
            if (is_string($entry) && trim($entry) !== '') {
                $items[] = [
                    'index' => $idx++,
                    'nama' => trim($entry),
                    'wajib' => true,
                ];
            } elseif (is_array($entry) && filled($entry['nama'] ?? $entry['nama_dokumen'] ?? null)) {
                $items[] = [
                    'index' => $idx++,
                    'nama' => trim((string) ($entry['nama'] ?? $entry['nama_dokumen'])),
                    'wajib' => (bool) ($entry['wajib'] ?? true),
                ];
            }
        }

        return $items;
    }

    /**
     * Cek kelengkapan profil dasar warga (NIK & alamat) sebelum/saat mengajukan surat.
     *
     * @return array{lengkap: bool, missing: array<int, string>}
     */
    public function checkProfilKelengkapan(User $user): array
    {
        $user->loadMissing('warga');
        $warga = $user->warga;

        $missing = [];
        if (blank($warga?->nik)) {
            $missing[] = 'NIK (16 digit)';
        }
        if (blank($warga?->alamat)) {
            $missing[] = 'Alamat lengkap';
        }
        if (blank($warga?->rt_id ?? $user->rt_id)) {
            $missing[] = 'Wilayah RT';
        }

        return [
            'lengkap' => count($missing) === 0,
            'missing' => $missing,
        ];
    }

    /**
     * Susun prefill data diri pemohon dari input lama, pengajuan tersimpan, atau profil warga.
     *
     * @return array<string, string>
     */
    public function buildPrefillPemohon(User $user, ?Surat $surat = null): array
    {
        $user->loadMissing('warga');
        $warga = $user->warga;
        $saved = is_array($surat?->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];

        return [
            'nama' => (string) old('pemohon.nama', $saved['nama'] ?? $warga?->nama_lengkap ?? $user->name ?? ''),
            'nik' => (string) old('pemohon.nik', $saved['nik'] ?? $warga?->nik ?? ''),
            'tempat_lahir' => (string) old('pemohon.tempat_lahir', $saved['tempat_lahir'] ?? $warga?->tempat_lahir ?? ''),
            'tanggal_lahir' => (string) old('pemohon.tanggal_lahir', $saved['tanggal_lahir'] ?? $warga?->tanggal_lahir?->format('Y-m-d') ?? ''),
            'jenis_kelamin' => (string) old('pemohon.jenis_kelamin', $saved['jenis_kelamin'] ?? $warga?->jenis_kelamin ?? 'L'),
            'agama' => (string) old('pemohon.agama', $saved['agama'] ?? $warga?->agama ?? ''),
            'pekerjaan' => (string) old('pemohon.pekerjaan', $saved['pekerjaan'] ?? $warga?->pekerjaan ?? ''),
            'alamat' => (string) old('pemohon.alamat', $saved['alamat'] ?? $warga?->alamat ?? ''),
        ];
    }

    /**
     * Bangun aturan validasi dan pesan kesalahan Bahasa Indonesia untuk form pengajuan & perbaikan surat.
     *
     * @return array{rules: array<string, mixed>, messages: array<string, string>}
     */
    public function buildValidationConfig(JenisSurat $jenis, ?Surat $existingSurat = null): array
    {
        $rules = [
            'rt_id' => ['required', 'integer', 'exists:wilayah,id'],
            'pemohon.nama' => ['required', 'string', 'max:120'],
            'pemohon.nik' => ['required', 'digits:16'],
            'pemohon.tempat_lahir' => ['nullable', 'string', 'max:100'],
            'pemohon.tanggal_lahir' => ['nullable', 'date'],
            'pemohon.jenis_kelamin' => ['nullable', 'in:L,P'],
            'pemohon.agama' => ['nullable', 'string', 'max:40'],
            'pemohon.pekerjaan' => ['nullable', 'string', 'max:80'],
            'pemohon.alamat' => ['required', 'string', 'max:255'],
        ];

        $messages = [
            'rt_id.required' => 'Pilih wilayah RT tempat tinggal Anda.',
            'pemohon.nama.required' => 'Nama lengkap pemohon wajib diisi.',
            'pemohon.nik.required' => 'NIK wajib dilengkapi sebelum mengajukan surat.',
            'pemohon.nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'pemohon.alamat.required' => 'Alamat lengkap wajib diisi sebelum mengajukan surat.',
        ];

        foreach ($jenis->effectiveFormFields() as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }

            $fieldRules = [(bool) ($field['required'] ?? true) ? 'required' : 'nullable'];
            $fieldRules[] = match ($field['type'] ?? 'text') {
                'number' => 'numeric',
                'date' => 'date',
                default => 'string',
            };
            if (($field['type'] ?? 'text') !== 'textarea') {
                $fieldRules[] = 'max:255';
            }

            $rules["isian.{$key}"] = $fieldRules;
            $messages["isian.{$key}.required"] = "Kolom {$field['label']} wajib diisi.";
        }

        // FR-14 — tanda tangan pemohon wajib bila template surat memerlukannya.
        if (($jenis->effectiveTemplateSettings()['use_ttd_pemohon'] ?? false) === true) {
            $hasExistingTtd = filled($existingSurat?->data_isian['_ttd_pemohon']['path'] ?? null);

            $rules['ttd_pemohon'] = [
                $hasExistingTtd ? 'nullable' : 'required',
                'string',
                'max:3000000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || ! preg_match('#^data:image/(png|jpeg);base64,#', $value)) {
                        $fail('Tanda tangan pemohon tidak valid. Buat ulang tanda tangan pada area yang tersedia.');
                    }
                },
            ];
            $messages['ttd_pemohon.required'] = 'Tanda tangan pemohon wajib dibuat sebelum mengirim pengajuan.';
            $messages['ttd_pemohon.max'] = 'Ukuran tanda tangan terlalu besar. Hapus lalu buat ulang tanda tangan.';
        }

        $persyaratanList = $this->normalizePersyaratan($jenis);
        $existingBerkas = is_array($existingSurat?->data_isian['_berkas'] ?? null)
            ? $existingSurat->data_isian['_berkas']
            : [];

        if (count($persyaratanList) > 0) {
            $rules['checklist'] = ['required', 'array'];
            $messages['checklist.required'] = 'Lengkapi checklist persyaratan wajib terlebih dahulu.';

            $hasMissingFileRule = false;
            foreach ($persyaratanList as $item) {
                $idx = $item['index'];
                $nama = $item['nama'];
                $wajib = $item['wajib'];
                $alreadyHasFile = isset($existingBerkas[$idx]['path'])
                    && is_string($existingBerkas[$idx]['path'])
                    && Storage::disk('local')->exists($existingBerkas[$idx]['path']);

                if ($wajib) {
                    $rules["checklist.{$idx}"] = ['accepted'];
                    $messages["checklist.{$idx}.accepted"] = "Centang kelengkapan syarat: {$nama}.";
                }

                $needUpload = $wajib && ! $alreadyHasFile;
                if ($needUpload) {
                    $hasMissingFileRule = true;
                }

                $rules["berkas.{$idx}"] = [
                    $needUpload ? 'required' : 'nullable',
                    'file',
                    'mimes:pdf,jpg,jpeg,png',
                    'max:5120',
                ];
                $messages["berkas.{$idx}.required"] = "Unggah berkas persyaratan wajib: {$nama}.";
                $messages["berkas.{$idx}.mimes"] = "Berkas {$nama} harus berformat PDF, JPG, atau PNG.";
                $messages["berkas.{$idx}.max"] = "Ukuran berkas {$nama} maksimal 5 MB.";
            }

            if ($hasMissingFileRule) {
                $rules['berkas'] = ['required', 'array'];
                $messages['berkas.required'] = 'Unggah semua berkas persyaratan wajib sebelum mengirim pengajuan.';
            } else {
                $rules['berkas'] = ['nullable', 'array'];
            }
        }

        return [
            'rules' => $rules,
            'messages' => $messages,
        ];
    }

    /**
     * Bangun struktur data_isian bersih dan simpan berkas persyaratan pada disk privat `local`.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function prepareDataIsian(
        Request $request,
        array $validated,
        JenisSurat $jenis,
        User $user,
        ?Surat $existingSurat = null,
    ): array {
        $cleanPemohon = [];
        foreach ($validated['pemohon'] ?? [] as $k => $v) {
            $cleanPemohon[$k] = trim((string) $v);
        }

        $cleanIsian = [];
        foreach ($jenis->effectiveFormFields() as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key !== '' && array_key_exists($key, $validated['isian'] ?? [])) {
                $cleanIsian[$key] = trim((string) ($validated['isian'][$key] ?? ''));
            }
        }

        $existingBerkas = is_array($existingSurat?->data_isian['_berkas'] ?? null)
            ? $existingSurat->data_isian['_berkas']
            : [];
        $berkasSaved = [];

        foreach ($this->normalizePersyaratan($jenis) as $item) {
            $idx = $item['index'];
            if ($request->hasFile("berkas.{$idx}")) {
                $file = $request->file("berkas.{$idx}");
                $storedPath = $file->store("surat-persyaratan/{$user->id}", 'local');
                $berkasSaved[$idx] = [
                    'persyaratan' => $item['nama'],
                    'path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ];
            } elseif (isset($existingBerkas[$idx])) {
                $berkasSaved[$idx] = $existingBerkas[$idx];
            }
        }

        $nomorPengajuan = $existingSurat?->data_isian['_nomor_pengajuan']
            ?? $this->generateNomorPengajuan();

        $cleanIsian['_pemohon'] = $cleanPemohon;
        $cleanIsian['_nomor_pengajuan'] = $nomorPengajuan;
        $cleanIsian['_berkas'] = $berkasSaved;

        $ttdPemohon = $this->storeTtdPemohon($request->input('ttd_pemohon'), $jenis, $user, $existingSurat);
        if ($ttdPemohon !== null) {
            $cleanIsian['_ttd_pemohon'] = $ttdPemohon;
        }

        return $cleanIsian;
    }

    /**
     * Simpan tanda tangan pemohon dari data URL canvas ke disk privat.
     *
     * @return array{path: string, updated_at: string}|null
     */
    private function storeTtdPemohon(mixed $payload, JenisSurat $jenis, User $user, ?Surat $existingSurat): ?array
    {
        $existing = $existingSurat?->data_isian['_ttd_pemohon'] ?? null;
        $existing = is_array($existing) && filled($existing['path'] ?? null) ? $existing : null;

        if (($jenis->effectiveTemplateSettings()['use_ttd_pemohon'] ?? false) !== true) {
            return $existing;
        }

        if (! is_string($payload) || ! preg_match('#^data:image/(png|jpeg);base64,#', $payload)) {
            return $existing;
        }

        $encoded = substr($payload, (int) strpos($payload, ',') + 1);
        $binary = base64_decode($encoded, true);

        if ($binary === false || $binary === '' || strlen($binary) > 2 * 1024 * 1024) {
            return $existing;
        }

        $extension = str_contains($payload, 'image/jpeg') ? 'jpg' : 'png';
        $path = 'surat-ttd/'.$user->id.'/'.Str::uuid().'.'.$extension;
        Storage::disk('local')->put($path, $binary);

        if ($existing && filled($existing['path'] ?? null) && Storage::disk('local')->exists((string) $existing['path'])) {
            Storage::disk('local')->delete((string) $existing['path']);
        }

        return [
            'path' => $path,
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Buat nomor pengajuan unik berformat SRT-YYYYMMDD-XXXX.
     */
    public function generateNomorPengajuan(): string
    {
        $lastId = (int) Surat::withTrashed()->max('id');

        return 'SRT-'.now()->format('Ymd').'-'.str_pad((string) ($lastId + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Susun riwayat status pengajuan surat secara kronologis untuk halaman detail warga (FR-SRT-05).
     *
     * @return array<int, array{waktu: ?CarbonInterface, status_label: string, judul: string, catatan: ?string, oleh: string, tone: string}>
     */
    public function buildRiwayatStatus(Surat $surat): array
    {
        $logs = Activity::query()
            ->where('subject_type', Surat::class)
            ->where('subject_id', $surat->id)
            ->with('causer')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $timeline = [
            [
                'waktu' => $surat->tanggal_pengajuan ?? $surat->created_at,
                'status_label' => SuratStatus::DIAJUKAN->label(),
                'judul' => 'Pengajuan surat dikirim oleh warga',
                'catatan' => null,
                'oleh' => 'Anda (Pemohon)',
                'tone' => 'warning',
            ],
        ];

        $trackedNotes = [];

        foreach ($logs as $log) {
            if ($log->event === 'created') {
                continue;
            }

            $attributes = data_get($log->attribute_changes, 'attributes')
                ?? data_get($log->properties, 'attributes')
                ?? [];

            $statusVal = $attributes['status'] ?? data_get($log->properties, 'status_baru');
            $statusEnum = is_string($statusVal) ? SuratStatus::tryFrom($statusVal) : null;

            $catatan = $attributes['catatan_kades']
                ?? $attributes['catatan_rt']
                ?? null;

            if (is_string($catatan) && trim($catatan) !== '') {
                $trackedNotes[] = trim($catatan);
            }

            $timeline[] = [
                'waktu' => $log->created_at,
                'status_label' => $statusEnum?->label() ?? 'Pembaruan',
                'judul' => $log->description ?: 'Pembaruan status pengajuan surat',
                'catatan' => is_string($catatan) && trim($catatan) !== '' ? trim($catatan) : null,
                'oleh' => $log->causer?->name ?? 'Sistem / Petugas',
                'tone' => $this->toneForSuratStatus($statusEnum),
            ];
        }

        if (filled($surat->catatan_rt) && ! in_array(trim((string) $surat->catatan_rt), $trackedNotes, true)) {
            $timeline[] = [
                'waktu' => $surat->updated_at ?? $surat->created_at,
                'status_label' => SuratStatus::DIVERIFIKASI_RT->label(),
                'judul' => 'Catatan Verifikasi Ketua RT',
                'catatan' => trim((string) $surat->catatan_rt),
                'oleh' => 'Ketua RT',
                'tone' => 'info',
            ];
        }

        if (filled($surat->catatan_kades) && ! in_array(trim((string) $surat->catatan_kades), $trackedNotes, true)) {
            $isRevision = $surat->status === SuratStatus::DRAFT;
            $timeline[] = [
                'waktu' => $surat->updated_at ?? $surat->created_at,
                'status_label' => $isRevision ? 'Perlu Perbaikan' : ($surat->status?->label() ?? 'Catatan Desa'),
                'judul' => $isRevision ? 'Surat dikembalikan untuk perbaikan' : 'Catatan Kepala Desa',
                'catatan' => trim((string) $surat->catatan_kades),
                'oleh' => 'Kepala Desa',
                'tone' => $isRevision ? 'warning' : 'danger',
            ];
        }

        if ($surat->status === SuratStatus::DITERBITKAN && $surat->tanggal_terbit) {
            $hasPublishedLog = collect($timeline)->contains(
                static fn (array $row): bool => $row['status_label'] === SuratStatus::DITERBITKAN->label()
            );
            if (! $hasPublishedLog) {
                $timeline[] = [
                    'waktu' => $surat->tanggal_terbit,
                    'status_label' => SuratStatus::DITERBITKAN->label(),
                    'judul' => 'Surat resmi diterbitkan dengan nomor surat & QR verifikasi',
                    'catatan' => filled($surat->nomor_surat) ? 'Nomor Surat: '.$surat->nomor_surat : null,
                    'oleh' => 'Kepala Desa',
                    'tone' => 'success',
                ];
            }
        }

        return $timeline;
    }

    private function toneForSuratStatus(?SuratStatus $status): string
    {
        if (! $status) {
            return 'primary';
        }

        return match ($status) {
            SuratStatus::DRAFT, SuratStatus::DIBATALKAN => 'neutral',
            SuratStatus::DIAJUKAN, SuratStatus::MENUNGGU_KADES => 'warning',
            SuratStatus::DIVERIFIKASI_RT, SuratStatus::DISETUJUI_KADES => 'info',
            SuratStatus::DITERBITKAN => 'success',
            SuratStatus::DITOLAK_RT, SuratStatus::DITOLAK_KADES => 'danger',
        };
    }
}
