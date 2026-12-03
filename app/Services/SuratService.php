<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\JenisSurat;
use App\Models\Surat;
use App\Models\SuratPenomoran;
use App\Models\SuratVerifikasi;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Throwable;

class SuratService
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
    ) {}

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

        $viewData = $this->buildViewData($surat);
        $paper = $this->resolveDompdfPaper($viewData['templateSettings']['paper_size'] ?? 'a4');

        $pdf = Pdf::loadView('pdf.surat', $viewData)
            ->setPaper($paper, 'portrait');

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

        $viewData = $this->buildViewData($surat);
        $paper = $this->resolveDompdfPaper($viewData['templateSettings']['paper_size'] ?? 'a4');

        $pdf = Pdf::loadView('pdf.surat', $viewData)
            ->setPaper($paper, 'portrait');

        $filename = filled($surat->nomor_surat)
            ? str_replace(['/', '\\', ' '], '-', (string) $surat->nomor_surat).'.pdf'
            : 'pratinjau-surat-'.$surat->id.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Stream pratinjau PDF DomPDF asli secara live dari data draf yang diketik di form pengajuan.
     *
     * @param  array<string, mixed>  $draftInput
     */
    public function renderLiveDraftPdf(
        JenisSurat $jenis,
        array $draftInput,
        ?User $pemohonUser = null,
        ?Wilayah $rt = null,
    ): Response {
        $pemohonData = is_array($draftInput['_pemohon'] ?? null) ? $draftInput['_pemohon'] : [];
        unset($draftInput['_pemohon']);

        $surat = new Surat([
            'user_id' => $pemohonUser?->id,
            'jenis_surat_id' => $jenis->id,
            'rt_id' => $rt?->id,
            'data_isian' => array_merge($draftInput, ['_pemohon' => $pemohonData]),
            'status' => SuratStatus::DRAFT,
            'tanggal_pengajuan' => now(),
        ]);

        $surat->setRelation('jenis', $jenis);
        if ($pemohonUser) {
            $pemohonUser->loadMissing('warga');
            $surat->setRelation('user', $pemohonUser);
        }
        if ($rt) {
            $surat->setRelation('rt', $rt);
        }

        $viewData = $this->buildViewData($surat, $pemohonData);
        $paper = $this->resolveDompdfPaper($viewData['templateSettings']['paper_size'] ?? 'a4');

        $pdf = Pdf::loadView('pdf.surat', $viewData)
            ->setPaper($paper, 'portrait');

        return $pdf->stream('pratinjau-live-'.($jenis->slug ?: 'surat').'.pdf');
    }

    /**
     * Stream pratinjau PDF DomPDF asli untuk editor visual Admin menggunakan data sampel/simulasi.
     *
     * @param  array<string, mixed>|null  $overrideSettings
     * @param  array<int, array<string, mixed>>|null  $overrideFormFields
     * @param  array<string, mixed>  $sampleIsian
     * @param  array<string, mixed>  $samplePemohon
     */
    public function renderStudioSamplePdf(
        ?JenisSurat $baseJenis = null,
        ?string $overrideNama = null,
        ?string $overrideKode = null,
        ?string $overrideHtml = null,
        ?array $overrideSettings = null,
        ?array $overrideFormFields = null,
        array $sampleIsian = [],
        array $samplePemohon = [],
    ): Response {
        $jenis = $baseJenis ? $baseJenis->replicate() : new JenisSurat;
        $jenis->id = $baseJenis?->id ?? 0;
        $jenis->nama = filled($overrideNama) ? $overrideNama : ($baseJenis?->nama ?? 'Surat Keterangan Desa');
        $jenis->slug = $baseJenis?->slug ?? Str::slug($jenis->nama);
        $jenis->kode_klasifikasi = filled($overrideKode) ? $overrideKode : ($baseJenis?->kode_klasifikasi ?? '470');
        $jenis->template_isi = $baseJenis?->template_isi;
        $jenis->template_html = $overrideHtml !== null ? $this->sanitizer->sanitize($overrideHtml) : $baseJenis?->template_html;
        $jenis->template_settings = $overrideSettings ?? $baseJenis?->template_settings;
        $jenis->form_fields = $overrideFormFields ?? $baseJenis?->form_fields;

        $defaultPemohon = array_merge([
            'nama' => 'Budi Santoso',
            'nik' => '3301010101010001',
            'tempat_lahir' => 'Semarang',
            'tanggal_lahir' => '1992-05-12',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'pekerjaan' => 'Wiraswasta',
            'alamat' => 'Jl. Melati No. 5',
        ], array_filter($samplePemohon, static fn ($v) => filled($v)));

        $defaultIsian = [];
        foreach ($jenis->effectiveFormFields() as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $defaultIsian[$key] = filled($sampleIsian[$key] ?? null)
                ? (string) $sampleIsian[$key]
                : ($field['label'] ?? 'Contoh Isian');
        }
        foreach ($sampleIsian as $k => $v) {
            if (filled($v)) {
                $defaultIsian[$k] = (string) $v;
            }
        }

        $rt = Wilayah::rt()->first() ?? new Wilayah(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);

        $surat = new Surat([
            'data_isian' => array_merge($defaultIsian, ['_pemohon' => $defaultPemohon]),
            'status' => SuratStatus::DRAFT,
            'tanggal_pengajuan' => now(),
        ]);
        $surat->setRelation('jenis', $jenis);
        $surat->setRelation('rt', $rt);

        $viewData = $this->buildViewData($surat, $defaultPemohon);
        $paper = $this->resolveDompdfPaper($viewData['templateSettings']['paper_size'] ?? 'a4');

        $pdf = Pdf::loadView('pdf.surat', $viewData)
            ->setPaper($paper, 'portrait');

        return $pdf->stream('pratinjau-template-dompdf.pdf');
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
     * @param  array<string, mixed>|null  $pemohonOverride
     * @return array<string, mixed>
     */
    public function buildViewData(Surat $surat, ?array $pemohonOverride = null): array
    {
        if ($surat->exists) {
            $surat->loadMissing(['user.warga', 'jenis', 'rt', 'verifikasi']);
        } else {
            $surat->loadMissing(['user.warga']);
        }

        $warga = $surat->user?->warga;
        $jenis = $surat->jenis;
        $storedPemohon = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
        $pemohon = $this->resolvePemohonProfile($warga, $surat->user, $surat->rt, array_merge($storedPemohon, $pemohonOverride ?? []));

        $kodeDesa = strtoupper(trim((string) pengaturan('kode_desa', 'DS-CONTOH'))) ?: 'DS-CONTOH';
        $kodeKlasifikasi = filled($jenis?->kode_klasifikasi)
            ? strtoupper(trim((string) $jenis->kode_klasifikasi))
            : '470';

        $nomorTampil = filled($surat->nomor_surat)
            ? $surat->nomor_surat
            : sprintf('%s/DRAFT/%s/%d', $kodeKlasifikasi, $kodeDesa, (int) now()->year);

        $ttdBase64 = null;
        $ttdPemohonBase64 = null;
        $qrSvgBase64 = null;
        $namaKades = null;

        // FR-14 — tanda tangan pemohon tersimpan privat per pengajuan.
        $ttdPemohonPath = $surat->data_isian['_ttd_pemohon']['path'] ?? null;
        if (is_string($ttdPemohonPath) && $ttdPemohonPath !== '' && Storage::disk('local')->exists($ttdPemohonPath)) {
            $mime = Storage::disk('local')->mimeType($ttdPemohonPath) ?: 'image/png';
            $ttdPemohonBase64 = 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('local')->get($ttdPemohonPath));
        }

        $kades = User::role(RoleName::KEPALA_DESA->value)
            ->where('is_active', true)
            ->first();

        // TTD Kepala Desa dan QR Verifikasi HANYA ditampilkan untuk surat berstatus DITERBITKAN
        if ($surat->status === SuratStatus::DITERBITKAN && $surat->exists) {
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
        } else {
            $namaKades = $kades?->name;
        }

        $templateSettings = $jenis
            ? $jenis->effectiveTemplateSettings()
            : [
                'use_kop_desa' => true,
                'use_header_judul' => true,
                'use_biodata_table' => true,
                'use_ttd_kades' => true,
                'use_ttd_pemohon' => false,
                'paper_size' => 'a4',
            ];

        $hasRichHtml = filled($jenis?->template_html);
        $resolvedBodyHtml = $this->resolveTemplateBody($surat, $pemohon, $nomorTampil, $namaKades);

        $extraIsian = [];
        if (is_array($surat->data_isian)) {
            foreach ($surat->data_isian as $key => $val) {
                if (str_starts_with((string) $key, '_')) {
                    continue;
                }
                $extraIsian[$key] = $val;
            }
        }

        $bodyContainsIsianToken = $hasRichHtml && str_contains((string) $jenis?->template_html, '[[isian:');

        return [
            'surat' => $surat,
            'jenis' => $jenis,
            'user' => $surat->user,
            'warga' => $warga,
            'pemohon' => $pemohon,
            'rt' => $surat->rt,
            'nomorTampil' => $nomorTampil,
            'templateSettings' => $templateSettings,
            'hasRichHtml' => $hasRichHtml,
            'resolvedBodyHtml' => $resolvedBodyHtml,
            'extraIsian' => $bodyContainsIsianToken ? [] : $extraIsian,
            'formFieldLabels' => collect($jenis?->effectiveFormFields() ?? [])->pluck('label', 'key')->all(),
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
            'ttdPemohonBase64' => $ttdPemohonBase64,
            'qrSvgBase64' => $qrSvgBase64,
            'namaKades' => $namaKades,
        ];
    }

    /**
     * Parse placeholder template_html atau template_isi secara aman (escaped HTML, tanpa eval Blade).
     *
     * @param  array<string, string>|null  $pemohonOverride
     */
    public function resolveTemplateBody(
        Surat $surat,
        ?array $pemohonOverride = null,
        ?string $nomorTampil = null,
        ?string $namaKades = null,
    ): string {
        if ($surat->exists) {
            $surat->loadMissing(['user.warga', 'jenis', 'rt']);
        }

        $warga = $surat->user?->warga;
        $storedPemohon = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
        $pemohon = $pemohonOverride ?? $this->resolvePemohonProfile($warga, $surat->user, $surat->rt, $storedPemohon);

        $dataIsian = is_array($surat->data_isian) ? $surat->data_isian : [];
        foreach (array_keys($dataIsian) as $key) {
            if (str_starts_with((string) $key, '_')) {
                unset($dataIsian[$key]);
            }
        }

        $nomorResolved = $nomorTampil ?: ($surat->nomor_surat ?: 'DRAFT');
        $tanggalResolved = ($surat->tanggal_terbit ?? now())->translatedFormat('d F Y');
        $namaDesa = (string) pengaturan('nama_desa', 'Desa Contoh');
        $namaKadesResolved = filled($namaKades) ? $namaKades : 'Kepala '.$namaDesa;

        // 1. Jika menggunakan template HTML Visual / Impor PDF
        $rawHtml = trim((string) ($surat->jenis?->template_html ?? ''));
        if ($rawHtml !== '') {
            $sanitizedHtml = $this->sanitizer->sanitize($rawHtml);

            return $this->substituteAllTokensInHtml(
                $sanitizedHtml,
                $pemohon,
                $dataIsian,
                $surat,
                $nomorResolved,
                $tanggalResolved,
                $namaDesa,
                $namaKadesResolved,
            );
        }

        // 2. Fallback template teks bawaan (template_isi) agar kompatibel penuh
        $rawTemplate = trim((string) ($surat->jenis?->template_isi ?? ''));

        if ($rawTemplate === '') {
            $keperluan = $dataIsian['keperluan'] ?? ($dataIsian['keterangan'] ?? 'keperluan administrasi');
            $namaPemohon = $pemohon['nama'] ?: 'Warga';

            return e("Yang bertanda tangan di bawah ini Pemerintah Desa menerangkan bahwa {$namaPemohon} benar merupakan warga kami dan mengajukan surat ini untuk {$keperluan}.");
        }

        $resolvedText = $this->substituteAllTokensInPlainText(
            $rawTemplate,
            $pemohon,
            $dataIsian,
            $surat,
            $nomorResolved,
            $tanggalResolved,
            $namaDesa,
            $namaKadesResolved,
        );

        return nl2br($resolvedText);
    }

    /**
     * Resolusi gabungan data pemohon (input form > data Warga > data User > '-').
     *
     * @param  array<string, mixed>  $override
     * @return array<string, string>
     */
    public function resolvePemohonProfile(
        ?Warga $warga,
        ?User $user,
        ?Wilayah $rt,
        array $override = [],
    ): array {
        $jkRaw = filled($override['jenis_kelamin'] ?? null)
            ? strtoupper(trim((string) $override['jenis_kelamin']))
            : ($warga?->jenis_kelamin ?? '');

        $jkLabel = match ($jkRaw) {
            'L', 'LAKI-LAKI' => 'Laki-laki',
            'P', 'PEREMPUAN' => 'Perempuan',
            default => '-',
        };

        $tglLahirRaw = filled($override['tanggal_lahir'] ?? null)
            ? (string) $override['tanggal_lahir']
            : ($warga?->tanggal_lahir?->format('Y-m-d') ?? '');

        $tglLahirFormatted = '-';
        if ($tglLahirRaw !== '') {
            try {
                $tglLahirFormatted = Carbon::parse($tglLahirRaw)->translatedFormat('d F Y');
            } catch (Throwable) {
                $tglLahirFormatted = $tglLahirRaw;
            }
        }

        $tempatLahir = filled($override['tempat_lahir'] ?? null)
            ? (string) $override['tempat_lahir']
            : ($warga?->tempat_lahir ?? '-');

        $ttl = ($tempatLahir !== '-' || $tglLahirFormatted !== '-')
            ? trim("{$tempatLahir}, {$tglLahirFormatted}", ' ,')
            : '-';

        $alamat = filled($override['alamat'] ?? null)
            ? (string) $override['alamat']
            : ($warga?->alamat ?? ($rt?->nama ?? '-'));

        return [
            'nama' => (string) (filled($override['nama'] ?? null) ? $override['nama'] : ($warga?->nama_lengkap ?? $user?->name ?? '-')),
            'nik' => (string) (filled($override['nik'] ?? null) ? $override['nik'] : ($warga?->nik ?? '-')),
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tglLahirFormatted,
            'ttl' => $ttl,
            'jenis_kelamin' => $jkLabel,
            'agama' => (string) (filled($override['agama'] ?? null) ? $override['agama'] : ($warga?->agama ?? '-')),
            'pekerjaan' => (string) (filled($override['pekerjaan'] ?? null) ? $override['pekerjaan'] : ($warga?->pekerjaan ?? '-')),
            'alamat' => $alamat,
            'rt' => $rt?->nama ?? '-',
            'no_hp' => (string) (filled($override['no_hp'] ?? null) ? $override['no_hp'] : ($warga?->no_hp ?? $user?->no_hp ?? '-')),
        ];
    }

    /**
     * @param  array<string, string>  $pemohon
     * @param  array<string, mixed>  $dataIsian
     */
    private function substituteAllTokensInHtml(
        string $html,
        array $pemohon,
        array $dataIsian,
        Surat $surat,
        string $nomorResolved,
        string $tanggalResolved,
        string $namaDesa,
        string $namaKades,
    ): string {
        $visualMap = $this->buildVisualTokenMap($pemohon, $nomorResolved, $tanggalResolved, $namaDesa, $namaKades);

        // Ganti token visual [[...]]
        $html = preg_replace_callback(
            '/\[\[([a-z0-9_:-]+)\]\]/i',
            function (array $m) use ($visualMap, $dataIsian): string {
                $key = strtolower($m[1]);

                if (isset($visualMap[$key])) {
                    return e($visualMap[$key]);
                }

                if (str_starts_with($key, 'isian:')) {
                    $fieldKey = substr($key, 6);
                    $val = $dataIsian[$fieldKey] ?? '-';

                    return nl2br(e(is_scalar($val) && trim((string) $val) !== '' ? (string) $val : '-'));
                }

                return '-';
            },
            $html
        ) ?? $html;

        // Dukungan tambahan apabila ada ekspresi legacy tersimpan
        return preg_replace_callback(
            '/\{\{\s*\$([a-zA-Z0-9_.\->\[\]\'"]+)\s*\}\}/',
            fn (array $m): string => nl2br(e($this->resolveLegacyExpression($m[1], $pemohon, $dataIsian, $surat))),
            $html
        ) ?? $html;
    }

    /**
     * @param  array<string, string>  $pemohon
     * @param  array<string, mixed>  $dataIsian
     */
    private function substituteAllTokensInPlainText(
        string $rawTemplate,
        array $pemohon,
        array $dataIsian,
        Surat $surat,
        string $nomorResolved,
        string $tanggalResolved,
        string $namaDesa,
        string $namaKades,
    ): string {
        $visualMap = $this->buildVisualTokenMap($pemohon, $nomorResolved, $tanggalResolved, $namaDesa, $namaKades);

        $segments = preg_split(
            '/(\{\{\s*\$[a-zA-Z0-9_.\->\[\]\'"]+\s*\}\}|\[\[[a-z0-9_:-]+\]\])/i',
            $rawTemplate,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        if ($segments === false) {
            return e($rawTemplate);
        }

        $output = '';

        foreach ($segments as $segment) {
            if (preg_match('/^\[\[([a-z0-9_:-]+)\]\]$/i', $segment, $vm)) {
                $key = strtolower($vm[1]);
                if (isset($visualMap[$key])) {
                    $output .= e($visualMap[$key]);
                } elseif (str_starts_with($key, 'isian:')) {
                    $fKey = substr($key, 6);
                    $val = $dataIsian[$fKey] ?? '-';
                    $output .= e(is_scalar($val) && trim((string) $val) !== '' ? (string) $val : '-');
                } else {
                    $output .= '-';
                }

                continue;
            }

            if (preg_match('/^\{\{\s*\$([a-zA-Z0-9_.\->\[\]\'"]+)\s*\}\}$/', $segment, $matches)) {
                $output .= e($this->resolveLegacyExpression($matches[1], $pemohon, $dataIsian, $surat));

                continue;
            }

            $output .= e($segment);
        }

        return $output;
    }

    /**
     * @param  array<string, string>  $pemohon
     * @return array<string, string>
     */
    private function buildVisualTokenMap(
        array $pemohon,
        string $nomorResolved,
        string $tanggalResolved,
        string $namaDesa,
        string $namaKades,
    ): array {
        return [
            'warga_nama' => $pemohon['nama'],
            'warga_nik' => $pemohon['nik'],
            'warga_ttl' => $pemohon['ttl'],
            'warga_jk' => $pemohon['jenis_kelamin'],
            'warga_agama' => $pemohon['agama'],
            'warga_pekerjaan' => $pemohon['pekerjaan'],
            'warga_alamat' => $pemohon['alamat'],
            'warga_rt' => $pemohon['rt'],
            'warga_no_hp' => $pemohon['no_hp'],
            'nomor_surat' => $nomorResolved,
            'tanggal_surat' => $tanggalResolved,
            'nama_desa' => $namaDesa,
            'nama_kades' => $namaKades,
        ];
    }

    /**
     * @param  array<string, string>  $pemohon
     * @param  array<string, mixed>  $dataIsian
     */
    private function resolveLegacyExpression(string $expr, array $pemohon, array $dataIsian, Surat $surat): string
    {
        $wargaMap = [
            'nama' => $pemohon['nama'],
            'nama_lengkap' => $pemohon['nama'],
            'nik' => $pemohon['nik'],
            'jenis_kelamin' => $pemohon['jenis_kelamin'],
            'tempat_lahir' => $pemohon['tempat_lahir'],
            'tanggal_lahir' => $pemohon['tanggal_lahir'],
            'agama' => $pemohon['agama'],
            'pekerjaan' => $pemohon['pekerjaan'],
            'alamat' => $pemohon['alamat'],
            'no_hp' => $pemohon['no_hp'],
        ];

        if (preg_match('/^warga->([a-zA-Z0-9_]+)$/', $expr, $m)) {
            return (string) ($wargaMap[$m[1]] ?? '-');
        }
        if (preg_match('/^user->([a-zA-Z0-9_]+)$/', $expr, $m)) {
            return (string) ($surat->user?->{$m[1]} ?? '-');
        }
        if (preg_match('/^rt->([a-zA-Z0-9_]+)$/', $expr, $m)) {
            return (string) ($surat->rt?->{$m[1]} ?? '-');
        }
        if (preg_match('/^data_isian(?:\.|\[[\'"]?)([a-zA-Z0-9_]+)(?:[\'"]?\])?$/', $expr, $m)) {
            $val = $dataIsian[$m[1]] ?? '-';

            return is_scalar($val) && trim((string) $val) !== '' ? (string) $val : '-';
        }

        return '-';
    }

    /**
     * @return string|array<int, float>
     */
    private function resolveDompdfPaper(string $paperSize): string|array
    {
        return match ($paperSize) {
            'f4' => [0.0, 0.0, 595.28, 935.43],
            'letter' => 'letter',
            default => 'a4',
        };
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
