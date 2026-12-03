<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\JenisSurat;
use App\Services\HtmlSanitizerService;
use App\Services\PdfTemplateImporterService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class JenisSuratStudio extends Component
{
    use WithFileUploads;
    use WithSigapAlerts;

    public ?int $jenisId = null;

    public string $nama = '';

    public string $kode_klasifikasi = '470';

    public string $deskripsi = '';

    public bool $aktif = true;

    /** @var array<int, string> */
    public array $persyaratan = ['Fotokopi KTP', 'Fotokopi KK'];

    /** @var array<int, array<string, mixed>> */
    public array $formFields = [];

    public string $templateHtml = '';

    public string $templateIsi = '';

    public bool $useKopDesa = true;

    public bool $useHeaderJudul = true;

    public bool $useBiodataTable = false;

    public bool $useTtdKades = true;

    public bool $useTtdPemohon = false;

    public string $paperSize = 'a4';

    public ?string $sourcePdfPath = null;

    public mixed $pdfUpload = null;

    public string $importMode = 'sigap_header';

    /** @var array<string, string> */
    public array $samplePemohon = [
        'nama' => 'Budi Santoso',
        'nik' => '3301010101010001',
        'tempat_lahir' => 'Semarang',
        'tanggal_lahir' => '1992-05-12',
        'jenis_kelamin' => 'L',
        'agama' => 'Islam',
        'pekerjaan' => 'Wiraswasta',
        'alamat' => 'Jl. Melati No. 5',
    ];

    /** @var array<string, string> */
    public array $sampleIsian = [];

    public function mount(?JenisSurat $jenis = null): void
    {
        if ($jenis && $jenis->exists) {
            $this->jenisId = $jenis->id;
            $this->nama = $jenis->nama;
            $this->kode_klasifikasi = $jenis->kode_klasifikasi ?? '470';
            $this->deskripsi = $jenis->deskripsi ?? '';
            $this->aktif = (bool) $jenis->aktif;
            $this->persyaratan = count($jenis->persyaratan ?? []) > 0
                ? array_values($jenis->persyaratan)
                : ['Fotokopi KTP'];
            $this->sourcePdfPath = $jenis->source_pdf_path;

            $settings = $jenis->effectiveTemplateSettings();
            $this->useKopDesa = $settings['use_kop_desa'];
            $this->useHeaderJudul = $settings['use_header_judul'];
            $this->useBiodataTable = $settings['use_biodata_table'];
            $this->useTtdKades = $settings['use_ttd_kades'];
            $this->useTtdPemohon = (bool) ($settings['use_ttd_pemohon'] ?? false);
            $this->paperSize = $settings['paper_size'];

            $this->formFields = $jenis->effectiveFormFields();

            if (filled($jenis->template_html)) {
                $this->templateHtml = $jenis->template_html;
                $this->templateIsi = $jenis->template_isi ?? '';
            } elseif (filled($jenis->template_isi)) {
                $converted = app(PdfTemplateImporterService::class)->convertTextToTemplate($jenis->template_isi, [
                    'use_kop_desa' => $this->useKopDesa,
                    'use_header_judul' => $this->useHeaderJudul,
                    'use_ttd_kades' => $this->useTtdKades,
                    'use_ttd_pemohon' => $this->useTtdPemohon,
                    'paper_size' => $this->paperSize,
                ]);
                $this->templateHtml = $converted['template_html'];
                $this->templateIsi = $jenis->template_isi;
                if (count($jenis->form_fields ?? []) === 0 && count($converted['form_fields']) > 0) {
                    $this->formFields = $converted['form_fields'];
                }
            } else {
                $this->applyDefaultVisualBody(false);
            }
        } else {
            $this->formFields = [
                [
                    'key' => 'keperluan',
                    'label' => 'Keperluan / Tujuan Surat',
                    'type' => 'text',
                    'required' => true,
                    'placeholder' => 'Contoh: Persyaratan administrasi bank / melamar kerja',
                ],
            ];
            $this->applyDefaultVisualBody(false);
        }

        $this->syncSampleIsianDefaults();
    }

    /**
     * Otomatis konversi file PDF ketika dipilih/diunggah pada form upload PDF.
     */
    public function updatedPdfUpload(): void
    {
        if ($this->pdfUpload) {
            $this->importFromPdf();
        }
    }

    /**
     * Konversi berkas PDF yang diunggah menjadi dokumen visual DomPDF & daftar Form Fields.
     */
    public function importFromPdf(): void
    {
        $this->validate([
            'pdfUpload' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'pdfUpload.required' => 'Pilih berkas PDF template surat terlebih dahulu.',
            'pdfUpload.mimes' => 'Berkas harus berformat PDF (.pdf).',
            'pdfUpload.max' => 'Ukuran maksimal berkas PDF adalah 5 MB.',
        ]);

        try {
            $importer = app(PdfTemplateImporterService::class);
            $keepRawHeader = $this->importMode === 'full_pdf';

            $imported = $importer->importFromUploadedPdf($this->pdfUpload, [
                'use_kop_desa' => ! $keepRawHeader,
                'use_header_judul' => ! $keepRawHeader,
                'use_ttd_kades' => $this->useTtdKades,
                'use_ttd_pemohon' => $this->useTtdPemohon,
                'paper_size' => $this->paperSize,
            ]);

            if (blank($this->nama) && filled($imported['suggested_nama'])) {
                $this->nama = $imported['suggested_nama'];
            }
            if (filled($imported['suggested_kode']) && ($this->kode_klasifikasi === '' || $this->kode_klasifikasi === '470')) {
                $this->kode_klasifikasi = $imported['suggested_kode'];
            }

            $this->templateHtml = $imported['template_html'];
            $this->templateIsi = $imported['template_isi'];
            $this->formFields = $imported['form_fields'];
            $this->useKopDesa = (bool) $imported['template_settings']['use_kop_desa'];
            $this->useHeaderJudul = (bool) $imported['template_settings']['use_header_judul'];
            $this->useBiodataTable = (bool) $imported['template_settings']['use_biodata_table'];
            $this->useTtdKades = (bool) $imported['template_settings']['use_ttd_kades'];
            $this->useTtdPemohon = (bool) ($imported['template_settings']['use_ttd_pemohon'] ?? false);
            $this->sourcePdfPath = $imported['source_pdf_path'];
            $this->pdfUpload = null;

            $this->syncSampleIsianDefaults();

            $this->dispatch('sigap-studio-set-html', html: $this->templateHtml);
            $this->toastSuccess(sprintf(
                'PDF berhasil dikonversi menjadi template visual siap pakai (%d kolom isian terdeteksi otomatis).',
                count($this->formFields)
            ));
        } catch (Throwable $e) {
            $this->pdfUpload = null;
            $this->toastError($e->getMessage());
        }
    }

    public function applyDefaultVisualBody(bool $dispatch = true): void
    {
        $this->templateHtml = <<<'HTML'
<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa:</p>
<table class="sigap-kv-table"><tbody>
<tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr>
<tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr>
<tr><td class="sigap-kv-label">Tempat / Tanggal Lahir</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_ttl]]</td></tr>
<tr><td class="sigap-kv-label">Jenis Kelamin</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_jk]]</td></tr>
<tr><td class="sigap-kv-label">Pekerjaan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_pekerjaan]]</td></tr>
<tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr>
<tr><td class="sigap-kv-label">Keperluan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr>
</tbody></table>
<p>Bahwa orang tersebut di atas adalah benar warga kami yang berkelakuan baik serta memerlukan surat keterangan ini untuk keperluan tersebut di atas.</p>
<p>Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>
HTML;
        $this->useBiodataTable = false;

        if ($dispatch) {
            $this->dispatch('sigap-studio-set-html', html: $this->templateHtml);
            $this->toastInfo('Template visual standar surat desa dimuat.');
        }
    }

    public function addSyarat(): void
    {
        $this->persyaratan[] = '';
    }

    public function removeSyarat(int $index): void
    {
        if (count($this->persyaratan) <= 1) {
            $this->persyaratan = [''];

            return;
        }

        unset($this->persyaratan[$index]);
        $this->persyaratan = array_values($this->persyaratan);
    }

    public function addFormField(): void
    {
        $n = count($this->formFields) + 1;
        $key = 'isian_'.$n;
        $this->formFields[] = [
            'key' => $key,
            'label' => "Kolom Isian {$n}",
            'type' => 'text',
            'required' => true,
            'placeholder' => '',
        ];
        $this->syncSampleIsianDefaults();
    }

    public function removeFormField(int $index): void
    {
        unset($this->formFields[$index]);
        $this->formFields = array_values($this->formFields);
    }

    /**
     * Sinkronisasi key slug dari label setiap kali admin mengubah label field form.
     */
    public function updatedFormFields(mixed $value, string $path): void
    {
        if (str_ends_with($path, '.label')) {
            $parts = explode('.', $path);
            $idx = (int) ($parts[0] ?? 0);
            if (isset($this->formFields[$idx])) {
                $slug = Str::slug((string) $value, '_');
                $this->formFields[$idx]['key'] = $slug !== '' ? substr($slug, 0, 48) : 'isian_'.($idx + 1);
                $this->syncSampleIsianDefaults();
            }
        }
    }

    public function saveStudio(?string $submittedHtml = null): mixed
    {
        if ($submittedHtml !== null) {
            $this->templateHtml = $submittedHtml;
        }

        $validated = $this->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:32'],
            'deskripsi' => ['nullable', 'string'],
            'aktif' => ['boolean'],
            'persyaratan' => ['nullable', 'array'],
            'persyaratan.*' => ['nullable', 'string', 'max:100'],
            'formFields' => ['nullable', 'array'],
            'formFields.*.label' => ['required', 'string', 'max:80'],
            'formFields.*.key' => ['nullable', 'string', 'max:48'],
            'formFields.*.type' => ['required', 'in:text,textarea,number,date'],
            'formFields.*.required' => ['boolean'],
            'formFields.*.placeholder' => ['nullable', 'string', 'max:150'],
            'templateHtml' => ['required', 'string'],
            'paperSize' => ['required', 'in:a4,f4,letter'],
        ], [
            'nama.required' => 'Nama jenis surat wajib diisi.',
            'templateHtml.required' => 'Isi dokumen visual surat tidak boleh kosong.',
            'formFields.*.label.required' => 'Label setiap kolom isian wajib diisi.',
        ]);

        $sanitizer = app(HtmlSanitizerService::class);
        $cleanHtml = $sanitizer->sanitize($validated['templateHtml']);
        $plainText = $sanitizer->toPlainText($cleanHtml);

        $cleanPersyaratan = array_values(array_filter(
            array_map(static fn (?string $item): string => trim((string) $item), $validated['persyaratan'] ?? []),
            static fn (string $item): bool => $item !== ''
        ));

        $cleanFields = [];
        $usedKeys = [];
        foreach ($validated['formFields'] ?? [] as $field) {
            $label = trim((string) $field['label']);
            $baseKey = Str::slug($field['key'] ?: $label, '_') ?: 'isian';
            $key = $baseKey;
            $c = 1;
            while (isset($usedKeys[$key])) {
                $key = $baseKey.'_'.$c++;
            }
            $usedKeys[$key] = true;

            $cleanFields[] = [
                'key' => substr($key, 0, 48),
                'label' => $label,
                'type' => $field['type'],
                'required' => (bool) ($field['required'] ?? true),
                'placeholder' => trim((string) ($field['placeholder'] ?? '')),
            ];
        }

        $settings = [
            'use_kop_desa' => $this->useKopDesa,
            'use_header_judul' => $this->useHeaderJudul,
            'use_biodata_table' => $this->useBiodataTable,
            'use_ttd_kades' => $this->useTtdKades,
            'use_ttd_pemohon' => $this->useTtdPemohon,
            'paper_size' => $this->paperSize,
        ];

        $payload = [
            'nama' => $validated['nama'],
            'slug' => $this->generateUniqueSlug($validated['nama'], $this->jenisId),
            'kode_klasifikasi' => filled($validated['kode_klasifikasi'] ?? null) ? trim((string) $validated['kode_klasifikasi']) : null,
            'deskripsi' => filled($validated['deskripsi'] ?? null) ? trim((string) $validated['deskripsi']) : null,
            'persyaratan' => $cleanPersyaratan,
            'template_html' => $cleanHtml,
            'template_isi' => $plainText,
            'form_fields' => $cleanFields,
            'template_settings' => $settings,
            'source_pdf_path' => $this->sourcePdfPath,
            'aktif' => $this->aktif,
        ];

        if ($this->jenisId) {
            $jenis = JenisSurat::findOrFail($this->jenisId);
            $oldPdf = $jenis->source_pdf_path;
            $jenis->update($payload);

            if ($oldPdf && $oldPdf !== $this->sourcePdfPath && Storage::disk('public')->exists($oldPdf)) {
                Storage::disk('public')->delete($oldPdf);
            }

            session()->flash('success', "Template visual DomPDF \"{$jenis->nama}\" berhasil diperbarui.");
        } else {
            $jenis = JenisSurat::create($payload);
            session()->flash('success', "Template visual DomPDF \"{$jenis->nama}\" berhasil dibuat dan siap digunakan.");
        }

        return $this->redirect(route('admin.jenis-surat.index'), navigate: true);
    }

    private function syncSampleIsianDefaults(): void
    {
        foreach ($this->formFields as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }
            if (! isset($this->sampleIsian[$key]) || $this->sampleIsian[$key] === '') {
                $this->sampleIsian[$key] = match ($field['type'] ?? 'text') {
                    'date' => now()->format('Y-m-d'),
                    'number' => '1',
                    default => 'Contoh '.($field['label'] ?? 'Data'),
                };
            }
        }
    }

    private function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($nama);
        $slug = $baseSlug ?: 'surat-desa';
        $counter = 1;

        while (
            JenisSurat::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function render(): View
    {
        return view('livewire.admin.jenis-surat-studio', [
            'visualTokens' => JenisSurat::availableVisualTokens(),
        ]);
    }
}
