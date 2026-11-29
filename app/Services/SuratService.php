<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\JenisSurat;
use App\Models\Surat;
use App\Models\SuratPenomoran;
use App\Models\SuratVerifikasi;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SuratService
{
    /**
     * Generate nomor surat otomatis dengan format {kode}/{counter:04d}/{kode_desa}/{tahun}.
     */
    public function generateNomor(JenisSurat $jenis, ?int $tahun = null): string
    {
        $tahun ??= (int) now()->year;
        $kode = filled($jenis->kode_klasifikasi) ? strtoupper(trim((string) $jenis->kode_klasifikasi)) : '470';
        $kodeDesa = strtoupper(trim((string) pengaturan('kode_desa', 'DS-CONTOH'))) ?: 'DS-CONTOH';

        $counter = DB::transaction(static function () use ($jenis, $tahun): int {
            $penomoran = SuratPenomoran::query()
                ->where('jenis_surat_id', $jenis->id)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if (! $penomoran) {
                $penomoran = SuratPenomoran::query()->create([
                    'jenis_surat_id' => $jenis->id,
                    'tahun' => $tahun,
                    'counter' => 0,
                ]);
                $penomoran = SuratPenomoran::query()
                    ->whereKey($penomoran->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $penomoran->counter++;
            $penomoran->save();

            return $penomoran->counter;
        });

        return sprintf('%s/%04d/%s/%d', $kode, $counter, $kodeDesa, $tahun);
    }

    /**
     * Generate dokumen PDF surat resmi, simpan ke storage publik, dan kembalikan path relatifnya.
     */
    public function generatePdf(Surat $surat): string
    {
        $surat->loadMissing(['user.warga', 'jenis', 'rt']);

        if (blank($surat->nomor_surat)) {
            $tahun = $surat->tanggal_terbit?->year ?? (int) now()->year;
            $surat->nomor_surat = $this->generateNomor($surat->jenis, $tahun);
        }

        $pdf = Pdf::loadView('pdf.surat', $this->buildViewData($surat))
            ->setPaper('a4', 'portrait');

        $safeNomor = str_replace(['/', '\\', ' '], '-', (string) $surat->nomor_surat);
        $path = "surat/{$safeNomor}.pdf";

        Storage::disk('public')->put($path, $pdf->output());

        $surat->file_pdf = $path;
        $surat->save();

        return $path;
    }

    /**
     * Stream pratinjau PDF surat langsung ke browser tanpa mengunduh file.
     */
    public function renderPreview(Surat $surat): Response
    {
        $surat->loadMissing(['user.warga', 'jenis', 'rt']);

        $pdf = Pdf::loadView('pdf.surat', $this->buildViewData($surat))
            ->setPaper('a4', 'portrait');

        $filename = filled($surat->nomor_surat)
            ? str_replace(['/', '\\', ' '], '-', (string) $surat->nomor_surat).'.pdf'
            : 'pratinjau-surat-'.$surat->id.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Buat atau ambil token verifikasi QR unik 64 karakter untuk surat.
     */
    public function generateQrToken(Surat $surat): string
    {
        $existing = SuratVerifikasi::query()->where('surat_id', $surat->id)->first();
        if ($existing) {
            return $existing->token;
        }

        $verifikasi = SuratVerifikasi::query()->create([
            'surat_id' => $surat->id,
            'token' => Str::random(64),
        ]);

        return $verifikasi->token;
    }

    /**
     * Susun data tampilan untuk template Blade PDF surat.
     *
     * @return array<string, mixed>
     */
    public function buildViewData(Surat $surat): array
    {
        $surat->loadMissing(['user.warga', 'jenis', 'rt', 'verifikasi']);

        $warga = $surat->user?->warga;
        $kodeDesa = strtoupper(trim((string) pengaturan('kode_desa', 'DS-CONTOH'))) ?: 'DS-CONTOH';
        $kodeKlasifikasi = filled($surat->jenis?->kode_klasifikasi)
            ? strtoupper(trim((string) $surat->jenis->kode_klasifikasi))
            : '470';

        $nomorTampil = filled($surat->nomor_surat)
            ? $surat->nomor_surat
            : sprintf('%s/DRAFT/%s/%d', $kodeKlasifikasi, $kodeDesa, (int) now()->year);

        $ttdBase64 = null;
        $qrSvgBase64 = null;
        $namaKades = null;

        // TTD Kepala Desa dan QR Verifikasi HANYA ditampilkan untuk surat berstatus DITERBITKAN
        if ($surat->status === SuratStatus::DITERBITKAN) {
            $kades = User::role(RoleName::KEPALA_DESA->value)
                ->where('is_active', true)
                ->first();

            $ttdOwner = ($kades && filled($kades->ttd_path))
                ? $kades
                : User::role([RoleName::KEPALA_DESA->value, RoleName::ADMIN->value])
                    ->where('is_active', true)
                    ->whereNotNull('ttd_path')
                    ->first();

            $namaKades = $kades?->name ?? $ttdOwner?->name;

            if ($ttdOwner && filled($ttdOwner->ttd_path)) {
                $ttdBase64 = $this->imageToDataUri($ttdOwner->ttd_path);
            }

            $token = $this->generateQrToken($surat);
            $verifyUrl = route('verifikasi.show', ['token' => $token]);
            $qrSvg = (string) QrCode::format('svg')->size(110)->margin(1)->generate($verifyUrl);
            $qrSvgBase64 = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);
        }

        return [
            'surat' => $surat,
            'jenis' => $surat->jenis,
            'user' => $surat->user,
            'warga' => $warga,
            'rt' => $surat->rt,
            'nomorTampil' => $nomorTampil,
            'resolvedBodyHtml' => $this->resolveTemplateBody($surat),
            'logoBase64' => $this->imageToDataUri(pengaturan('logo')),
            'kopBase64' => $this->imageToDataUri(pengaturan('kop_surat')),
            'identitas' => [
                'nama_desa' => pengaturan('nama_desa', 'Desa Contoh'),
                'kecamatan' => pengaturan('kecamatan', ''),
                'kabupaten' => pengaturan('kabupaten', ''),
                'provinsi' => pengaturan('provinsi', ''),
                'kode_pos' => pengaturan('kode_pos', ''),
                'email_desa' => pengaturan('email_desa', ''),
                'telepon_desa' => pengaturan('telepon_desa', ''),
                'alamat_kantor' => pengaturan('alamat_kantor', ''),
            ],
            'ttdBase64' => $ttdBase64,
            'qrSvgBase64' => $qrSvgBase64,
            'namaKades' => $namaKades,
        ];
    }

    /**
     * Parse placeholder template_isi secara aman (escaped HTML, tanpa eval Blade).
     */
    public function resolveTemplateBody(Surat $surat): string
    {
        $surat->loadMissing(['user.warga', 'jenis', 'rt']);

        $warga = $surat->user?->warga;
        $dataIsian = is_array($surat->data_isian) ? $surat->data_isian : [];
        $rawTemplate = trim((string) ($surat->jenis?->template_isi ?? ''));

        if ($rawTemplate === '') {
            $keperluan = $dataIsian['keperluan'] ?? ($dataIsian['keterangan'] ?? 'keperluan administrasi');
            $namaPemohon = $warga?->nama_lengkap ?? $surat->user?->name ?? 'Warga';

            return e("Yang bertanda tangan di bawah ini Pemerintah Desa menerangkan bahwa {$namaPemohon} benar merupakan warga kami dan mengajukan surat ini untuk {$keperluan}.");
        }

        $segments = preg_split(
            '/(\{\{\s*\$[a-zA-Z0-9_.\->\[\]\'"]+\s*\}\})/',
            $rawTemplate,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        if ($segments === false) {
            return nl2br(e($rawTemplate));
        }

        $wargaMap = [
            'nama' => $warga?->nama_lengkap ?? $surat->user?->name ?? '-',
            'nama_lengkap' => $warga?->nama_lengkap ?? $surat->user?->name ?? '-',
            'nik' => $warga?->nik ?? '-',
            'jenis_kelamin' => $warga?->jenis_kelamin === 'P' ? 'Perempuan' : ($warga?->jenis_kelamin === 'L' ? 'Laki-laki' : '-'),
            'tempat_lahir' => $warga?->tempat_lahir ?? '-',
            'tanggal_lahir' => $warga?->tanggal_lahir?->translatedFormat('d F Y') ?? '-',
            'agama' => $warga?->agama ?? '-',
            'pekerjaan' => $warga?->pekerjaan ?? '-',
            'alamat' => $warga?->alamat ?? ($surat->rt?->nama ?? '-'),
            'no_hp' => $warga?->no_hp ?? $surat->user?->no_hp ?? '-',
        ];

        $output = '';

        foreach ($segments as $segment) {
            if (preg_match('/^\{\{\s*\$([a-zA-Z0-9_.\->\[\]\'"]+)\s*\}\}$/', $segment, $matches)) {
                $expr = $matches[1];
                $resolved = '-';

                if (preg_match('/^warga->([a-zA-Z0-9_]+)$/', $expr, $m)) {
                    $resolved = (string) ($wargaMap[$m[1]] ?? '-');
                } elseif (preg_match('/^user->([a-zA-Z0-9_]+)$/', $expr, $m)) {
                    $resolved = (string) ($surat->user?->{$m[1]} ?? '-');
                } elseif (preg_match('/^rt->([a-zA-Z0-9_]+)$/', $expr, $m)) {
                    $resolved = (string) ($surat->rt?->{$m[1]} ?? '-');
                } elseif (preg_match('/^data_isian(?:\.|\[[\'"]?)([a-zA-Z0-9_]+)(?:[\'"]?\])?$/', $expr, $m)) {
                    $val = $dataIsian[$m[1]] ?? '-';
                    $resolved = is_scalar($val) ? (string) $val : '-';
                }

                $output .= e($resolved);
            } else {
                $output .= e($segment);
            }
        }

        return nl2br($output);
    }

    /**
     * Konversi berkas gambar di disk public ke base64 data URI agar aman dirender DomPDF.
     */
    protected function imageToDataUri(?string $relativePath): ?string
    {
        if (blank($relativePath) || ! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        $contents = Storage::disk('public')->get($relativePath);
        $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION) ?: 'png');
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return sprintf('data:%s;base64,%s', $mime, base64_encode($contents));
    }
}
