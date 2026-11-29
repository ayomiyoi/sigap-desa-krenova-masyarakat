<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Smalot\PdfParser\Parser as PdfParser;
use Symfony\Component\Process\Process;
use Throwable;

class PdfTemplateImporterService
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
    ) {}

    /**
     * Simpan berkas PDF sumber, ekstrak isinya, dan konversi ke template DomPDF + field form siap pakai.
     *
     * @param  array{
     *     use_kop_desa?: bool,
     *     use_header_judul?: bool,
     *     use_ttd_kades?: bool,
     *     paper_size?: string
     * }  $options
     * @return array{
     *     source_pdf_path: string,
     *     suggested_nama: ?string,
     *     suggested_kode: ?string,
     *     template_html: string,
     *     template_isi: string,
     *     form_fields: array<int, array<string, mixed>>,
     *     template_settings: array<string, mixed>,
     *     raw_excerpt: string
     * }
     */
    public function importFromUploadedPdf(UploadedFile $pdfFile, array $options = []): array
    {
        $filename = sprintf('sumber-%d-%s.pdf', time(), Str::lower(Str::random(5)));
        $storedPath = Storage::disk('public')->putFileAs('template-surat-sumber', $pdfFile, $filename);
        $absolutePath = Storage::disk('public')->path($storedPath);

        $rawText = $this->extractTextFromFile($absolutePath);

        if (trim($rawText) === '') {
            throw new RuntimeException(
                'Berkas PDF tidak memiliki teks yang dapat dibaca (kemungkinan hasil scan gambar). Unggah PDF berbasis teks dari Word/Google Docs atau susun template di Editor Visual.'
            );
        }

        $parsed = $this->convertTextToTemplate($rawText, $options);
        $parsed['source_pdf_path'] = $storedPath;

        return $parsed;
    }

    /**
     * Ekstrak teks mentah dari berkas PDF lokal (prioritas pdftotext -layout lalu Smalot\PdfParser).
     */
    public function extractTextFromFile(string $absolutePath): string
    {
        $text = '';

        try {
            $pdftotext = trim((string) @shell_exec('command -v pdftotext'));
            if ($pdftotext !== '') {
                $process = new Process([$pdftotext, '-layout', '-enc', 'UTF-8', $absolutePath, '-']);
                $process->setTimeout(15);
                $process->run();

                if ($process->isSuccessful()) {
                    $text = trim($process->getOutput());
                }
            }
        } catch (Throwable) {
            $text = '';
        }

        if ($text !== '') {
            return $text;
        }

        try {
            $parser = new PdfParser;
            $pdf = $parser->parseFile($absolutePath);

            return trim($pdf->getText());
        } catch (Throwable $e) {
            throw new RuntimeException('Gagal membaca struktur berkas PDF: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Konversi teks hasil ekstraksi PDF menjadi struktur HTML visual DomPDF & skema Form Fields.
     *
     * @param  array{
     *     use_kop_desa?: bool,
     *     use_header_judul?: bool,
     *     use_ttd_kades?: bool,
     *     paper_size?: string
     * }  $options
     * @return array{
     *     suggested_nama: ?string,
     *     suggested_kode: ?string,
     *     template_html: string,
     *     template_isi: string,
     *     form_fields: array<int, array<string, mixed>>,
     *     template_settings: array<string, mixed>,
     *     raw_excerpt: string
     * }
     */
    public function convertTextToTemplate(string $rawText, array $options = []): array
    {
        $useKopDesa = array_key_exists('use_kop_desa', $options) ? (bool) $options['use_kop_desa'] : true;
        $useHeaderJudul = array_key_exists('use_header_judul', $options) ? (bool) $options['use_header_judul'] : true;
        $useTtdKades = array_key_exists('use_ttd_kades', $options) ? (bool) $options['use_ttd_kades'] : true;
        $paperCandidate = (string) ($options['paper_size'] ?? 'a4');
        $paperSize = in_array($paperCandidate, ['a4', 'f4', 'letter'], true)
            ? $paperCandidate
            : 'a4';

        $normalized = str_replace(["\r\n", "\r", "\f"], ["\n", "\n", "\n"], $rawText);
        $rawLines = array_map(
            static fn (string $line): string => rtrim((string) preg_replace('/[ \t]{2,}/', '  ', $line)),
            explode("\n", $normalized)
        );

        $suggestedNama = null;
        $suggestedKode = null;

        // 1. Deteksi judul & nomor surat serta potong KOP/TTD duplikat bila dikelola otomatis oleh SIGAP
        $titleIndex = null;
        $nomorIndex = null;

        foreach ($rawLines as $idx => $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            if ($titleIndex === null && preg_match('/^(SURAT\s+(KETERANGAN|PENGANTAR|IZIN|REKOMENDASI|PERNYATAAN|PEMBERITAHUAN|EDARAN)[A-Z0-9\s\-\/]*)$/i', $trimmed, $m)) {
                $titleIndex = $idx;
                $suggestedNama = Str::title(strtolower(trim($m[1])));
            }

            if ($nomorIndex === null && preg_match('/^Nomor\s*[:\-]\s*(.+)$/i', $trimmed, $m)) {
                $nomorIndex = $idx;
                if (preg_match('/\b(\d{2,4}(?:\.\d+)?)\b/', $m[1], $kodeMatch)) {
                    $suggestedKode = $kodeMatch[1];
                }
            }
        }

        $startIndex = 0;
        if ($useKopDesa && $titleIndex !== null && $titleIndex <= 12) {
            $hasHeaderKeyword = false;
            for ($i = 0; $i < $titleIndex; $i++) {
                if (preg_match('/PEMERINTAH|KABUPATEN|KOTA|KECAMATAN|KANTOR\s+KEPALA\s+DESA|KELURAHAN|ALAMAT|KODE\s+POS|TELP/i', $rawLines[$i])) {
                    $hasHeaderKeyword = true;
                    break;
                }
            }
            if ($hasHeaderKeyword) {
                $startIndex = $titleIndex;
            }
        }

        if ($useHeaderJudul && $titleIndex !== null && $startIndex <= $titleIndex) {
            $startIndex = ($nomorIndex !== null && $nomorIndex > $titleIndex && $nomorIndex <= $titleIndex + 2)
                ? $nomorIndex + 1
                : $titleIndex + 1;
        }

        $endIndex = count($rawLines);
        if ($useTtdKades) {
            $scanStart = max($startIndex, count($rawLines) - 14);
            for ($i = $scanStart; $i < count($rawLines); $i++) {
                $trimmed = trim($rawLines[$i]);
                if (preg_match('/^(Dikeluarkan\s+di|Ditetapkan\s+di|Mengetahui|Kepala\s+Desa|Plt\.?\s*Kepala\s+Desa|Pj\.?\s*Kepala\s+Desa|Ditandatangani\s+secara\s+elektronik|Dokumen\s+ini\s+sah)/i', $trimmed)) {
                    $endIndex = $i;
                    break;
                }
            }
        }

        $workingLines = array_slice($rawLines, $startIndex, max(0, $endIndex - $startIndex));
        if (count($workingLines) === 0) {
            $workingLines = $rawLines;
        }

        /** @var array<string, array<string, mixed>> $fieldsMap */
        $fieldsMap = [];
        $blocksHtml = [];
        $kvBuffer = [];
        $paragraphBuffer = [];
        $blankPlaceholderCount = 0;

        $flushParagraph = function () use (&$paragraphBuffer, &$blocksHtml): void {
            if (count($paragraphBuffer) === 0) {
                return;
            }

            $joined = implode(' ', $paragraphBuffer);
            $joined = trim((string) preg_replace('/\s{2,}/', ' ', $joined));
            if ($joined !== '') {
                $blocksHtml[] = '<p>'.e($joined).'</p>';
            }
            $paragraphBuffer = [];
        };

        $flushKvTable = function () use (&$kvBuffer, &$blocksHtml): void {
            if (count($kvBuffer) === 0) {
                return;
            }

            $rowsHtml = '';
            foreach ($kvBuffer as $row) {
                $rowsHtml .= sprintf(
                    '<tr><td class="sigap-kv-label">%s</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">%s</td></tr>',
                    e($row['label']),
                    e($row['token'])
                );
            }
            $blocksHtml[] = '<table class="sigap-kv-table"><tbody>'.$rowsHtml.'</tbody></table>';
            $kvBuffer = [];
        };

        foreach ($workingLines as $line) {
            $trimmed = trim($line);

            // Abaikan garis pembatas kop/halaman atau footer URL verifikasi
            if ($trimmed === '' || preg_match('/^[-_=]{4,}$/', $trimmed) || preg_match('/^Verifikasi\s+keaslian/i', $trimmed)) {
                $flushKvTable();
                $flushParagraph();

                continue;
            }

            // Deteksi baris pasangan Label : Nilai
            if (preg_match('/^([A-Za-z0-9\/\.\s\(\)\-]{2,46}?)\s*:\s*(.*)$/u', $trimmed, $kvMatch)) {
                $rawLabel = trim($kvMatch[1]);
                $rawValue = trim($kvMatch[2]);

                // Hindari kalimat pembuka berakhiran titik dua ("bahwa:", "sebagai berikut:")
                $isProseColon = (bool) preg_match('/\b(bahwa|berikut|sebagaimana|yaitu|yakni|adalah|meliputi)\s*$/i', $rawLabel);
                $isHeaderNomor = (bool) preg_match('/^Nomor$/i', $rawLabel);

                if (! $isProseColon && ! $isHeaderNomor) {
                    $flushParagraph();
                    $token = $this->resolveKvToken($rawLabel, $rawValue, $fieldsMap);
                    $kvBuffer[] = [
                        'label' => $rawLabel,
                        'token' => $token,
                    ];

                    continue;
                }
            }

            $flushKvTable();

            $processedLine = $this->replaceInlinePlaceholders($trimmed, $fieldsMap, $blankPlaceholderCount);

            if (preg_match('/^(SURAT\s+[A-Z0-9\s\-\/]+)$/i', $trimmed)) {
                $flushParagraph();
                $blocksHtml[] = '<p style="text-align: center;"><strong>'.e($processedLine).'</strong></p>';

                continue;
            }

            if (preg_match('/^Nomor\s*:\s*/i', $trimmed)) {
                $flushParagraph();
                $blocksHtml[] = '<p style="text-align: center;">Nomor: [[nomor_surat]]</p>';

                continue;
            }

            $paragraphBuffer[] = $processedLine;

            // Akhiri paragraf secara alami bila diakhiri titik / titik dua / kalimat singkat
            if (preg_match('/[\.\:\!\?]$/', $trimmed) && strlen($trimmed) < 75) {
                $flushParagraph();
            }
        }

        $flushKvTable();
        $flushParagraph();

        if (count($blocksHtml) === 0) {
            $blocksHtml[] = '<p>'.e(trim($rawText)).'</p>';
        }

        if (count($fieldsMap) === 0) {
            $fieldsMap['keperluan'] = [
                'key' => 'keperluan',
                'label' => 'Keperluan / Tujuan Surat',
                'type' => 'text',
                'required' => true,
                'placeholder' => 'Masukkan keperluan pengajuan surat',
            ];
        }

        $sanitizedHtml = $this->sanitizer->sanitize(implode("\n", $blocksHtml));
        $plainText = $this->sanitizer->toPlainText($sanitizedHtml);

        return [
            'suggested_nama' => $suggestedNama,
            'suggested_kode' => $suggestedKode,
            'template_html' => $sanitizedHtml,
            'template_isi' => $plainText,
            'form_fields' => array_values($fieldsMap),
            'template_settings' => [
                'use_kop_desa' => $useKopDesa,
                'use_header_judul' => $useHeaderJudul,
                'use_biodata_table' => false,
                'use_ttd_kades' => $useTtdKades,
                'paper_size' => $paperSize,
            ],
            'raw_excerpt' => Str::limit($plainText, 400),
        ];
    }

    /**
     * Petakan label baris KV (`Label : Nilai`) ke token warga standar atau field form dinamis.
     *
     * @param  array<string, array<string, mixed>>  $fieldsMap
     */
    private function resolveKvToken(string $label, string $rawValue, array &$fieldsMap): string
    {
        $standardToken = $this->matchStandardTokenByLabel($label);
        if ($standardToken !== null) {
            return $standardToken;
        }

        if (preg_match('/^\[\[([a-z0-9_:-]+)\]\]$/i', $rawValue, $m)) {
            $key = $m[1];
            if (str_starts_with($key, 'isian:')) {
                $fieldKey = substr($key, 6);
                $this->registerField($fieldsMap, $fieldKey, $label);
            }

            return '[['.$key.']]';
        }

        if (preg_match('/^\{\{\s*\$([a-zA-Z0-9_.\->\[\]\'"]+)\s*\}\}$/', $rawValue, $m)) {
            $mapped = $this->mapLegacyExpressionToToken($m[1], $label, $fieldsMap);
            if ($mapped !== null) {
                return $mapped;
            }
        }

        $key = $this->buildFieldKey($label);
        $this->registerField($fieldsMap, $key, $label);

        return "[[isian:{$key}]]";
    }

    /**
     * Ganti placeholder dalam paragraf seperti [Nama], {keperluan}, {{ $warga->nama }}, atau titik-titik isian.
     *
     * @param  array<string, array<string, mixed>>  $fieldsMap
     */
    private function replaceInlinePlaceholders(string $line, array &$fieldsMap, int &$blankCounter): string
    {
        // Legacy Blade expression -> visual token
        $line = preg_replace_callback(
            '/\{\{\s*\$([a-zA-Z0-9_.\->\[\]\'"]+)\s*\}\}/',
            function (array $m) use (&$fieldsMap): string {
                return $this->mapLegacyExpressionToToken($m[1], null, $fieldsMap) ?? $m[0];
            },
            $line
        ) ?? $line;

        // Placeholder kurung siku / kurawal / chevron: [Nama Warga], {keperluan}, <<alamat>>
        $line = preg_replace_callback(
            '/(?:\[\[([a-zA-Z0-9_:\-\s]+)\]\]|\[([a-zA-Z0-9_\/\.\-\s]{2,40})\]|\{([a-zA-Z0-9_\/\.\-\s]{2,40})\}|<<([a-zA-Z0-9_\/\.\-\s]{2,40})>>)/u',
            function (array $m) use (&$fieldsMap): string {
                if (! empty($m[1])) {
                    $tokenName = trim($m[1]);
                    if (str_starts_with($tokenName, 'isian:')) {
                        $fKey = $this->buildFieldKey(substr($tokenName, 6));
                        $this->registerField($fieldsMap, $fKey, Str::title(str_replace('_', ' ', $fKey)));

                        return "[[isian:{$fKey}]]";
                    }

                    return "[[{$tokenName}]]";
                }

                $rawLabel = trim((string) ($m[2] ?: $m[3] ?: $m[4] ?? ''));
                $standard = $this->matchStandardTokenByLabel($rawLabel);
                if ($standard !== null) {
                    return $standard;
                }

                $key = $this->buildFieldKey($rawLabel);
                $label = Str::title(str_replace(['_', '-'], ' ', $rawLabel));
                $this->registerField($fieldsMap, $key, $label);

                return "[[isian:{$key}]]";
            },
            $line
        ) ?? $line;

        // Titik-titik atau garis bawah panjang (..... / _____) dalam kalimat
        $line = preg_replace_callback(
            '/(?:\.{4,}|_{4,})/',
            function () use (&$fieldsMap, &$blankCounter, $line): string {
                $blankCounter++;
                if ($blankCounter === 1 && preg_match('/keperluan|tujuan/i', $line)) {
                    $this->registerField($fieldsMap, 'keperluan', 'Keperluan / Tujuan Surat');

                    return '[[isian:keperluan]]';
                }

                $key = "isian_{$blankCounter}";
                $label = "Isian Surat {$blankCounter}";
                $this->registerField($fieldsMap, $key, $label);

                return "[[isian:{$key}]]";
            },
            $line
        ) ?? $line;

        return $line;
    }

    private function matchStandardTokenByLabel(string $label): ?string
    {
        $norm = strtolower(trim((string) preg_replace('/[^a-z0-9\s]/i', ' ', $label)));
        $norm = trim((string) preg_replace('/\s+/', ' ', $norm));

        return match (true) {
            preg_match('/^(nama|nama lengkap|nama warga|nama pemohon)$/', $norm) === 1 => '[[warga_nama]]',
            preg_match('/^(nik|no ktp|nomor ktp|nomor induk kependudukan|nik pemohon)$/', $norm) === 1 => '[[warga_nik]]',
            preg_match('/^(tempat\s*tanggal lahir|tempat\s*tgl lahir|ttl)$/', $norm) === 1 => '[[warga_ttl]]',
            preg_match('/^(jenis kelamin|kelamin|jk)$/', $norm) === 1 => '[[warga_jk]]',
            $norm === 'agama' => '[[warga_agama]]',
            $norm === 'pekerjaan' => '[[warga_pekerjaan]]',
            preg_match('/^(alamat|alamat lengkap|alamat domisili|tempat tinggal)$/', $norm) === 1 => '[[warga_alamat]]',
            preg_match('/^(rt|wilayah rt|rt rw|rt asal)$/', $norm) === 1 => '[[warga_rt]]',
            preg_match('/^(nomor surat|no surat)$/', $norm) === 1 => '[[nomor_surat]]',
            preg_match('/^(tanggal surat|tgl surat|tanggal)$/', $norm) === 1 => '[[tanggal_surat]]',
            preg_match('/^(nama desa|desa)$/', $norm) === 1 => '[[nama_desa]]',
            preg_match('/^(kepala desa|nama kepala desa|nama kades)$/', $norm) === 1 => '[[nama_kades]]',
            default => null,
        };
    }

    /**
     * @param  array<string, array<string, mixed>>  $fieldsMap
     */
    private function mapLegacyExpressionToToken(string $expr, ?string $fallbackLabel, array &$fieldsMap): ?string
    {
        if (preg_match('/^warga->([a-zA-Z0-9_]+)$/', $expr, $m)) {
            return match ($m[1]) {
                'nama', 'nama_lengkap' => '[[warga_nama]]',
                'nik' => '[[warga_nik]]',
                'jenis_kelamin' => '[[warga_jk]]',
                'agama' => '[[warga_agama]]',
                'pekerjaan' => '[[warga_pekerjaan]]',
                'alamat' => '[[warga_alamat]]',
                'tanggal_lahir', 'tempat_lahir' => '[[warga_ttl]]',
                default => null,
            };
        }

        if (preg_match('/^rt->/', $expr)) {
            return '[[warga_rt]]';
        }

        if (preg_match('/^data_isian(?:\.|\[[\'"]?)([a-zA-Z0-9_]+)(?:[\'"]?\])?$/', $expr, $m)) {
            $key = $this->buildFieldKey($m[1]);
            $label = $fallbackLabel ?: Str::title(str_replace('_', ' ', $key));
            $this->registerField($fieldsMap, $key, $label);

            return "[[isian:{$key}]]";
        }

        return null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $fieldsMap
     */
    private function registerField(array &$fieldsMap, string $key, string $label): void
    {
        if (isset($fieldsMap[$key])) {
            return;
        }

        $lowerLabel = strtolower($label);
        $type = match (true) {
            str_contains($lowerLabel, 'tanggal') || str_contains($lowerLabel, 'tgl') => 'date',
            str_contains($lowerLabel, 'penghasilan') || str_contains($lowerLabel, 'jumlah') || str_contains($lowerLabel, 'luas') => 'number',
            str_contains($lowerLabel, 'keterangan') || str_contains($lowerLabel, 'uraian') || str_contains($lowerLabel, 'alamat') => 'textarea',
            default => 'text',
        };

        $fieldsMap[$key] = [
            'key' => $key,
            'label' => trim($label),
            'type' => $type,
            'required' => true,
            'placeholder' => 'Masukkan '.strtolower(trim($label)),
        ];
    }

    private function buildFieldKey(string $raw): string
    {
        $slug = Str::slug($raw, '_');

        return $slug !== '' ? substr($slug, 0, 48) : 'isian';
    }
}
