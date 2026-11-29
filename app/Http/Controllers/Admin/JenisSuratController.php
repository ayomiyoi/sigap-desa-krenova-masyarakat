<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Services\HtmlSanitizerService;
use App\Services\PdfTemplateImporterService;
use App\Services\SuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JenisSuratController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
        private readonly PdfTemplateImporterService $pdfImporter,
        private readonly SuratService $suratService,
    ) {}

    public function index(): View
    {
        return view('admin.jenis-surat.index', [
            'jenis' => JenisSurat::latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.jenis-surat.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:32'],
            'deskripsi' => ['nullable', 'string'],
            'persyaratan' => ['nullable', 'array'],
            'persyaratan.*' => ['string', 'max:100'],
            'template_isi' => ['nullable', 'string'],
            'template_html' => ['nullable', 'string'],
            'template_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'form_fields' => ['nullable', 'array'],
            'template_settings' => ['nullable', 'array'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('template_pdf')) {
            $imported = $this->pdfImporter->importFromUploadedPdf($request->file('template_pdf'));
            $data['template_html'] = $imported['template_html'];
            $data['template_isi'] = $imported['template_isi'];
            $data['form_fields'] = $imported['form_fields'];
            $data['template_settings'] = $imported['template_settings'];
            $data['source_pdf_path'] = $imported['source_pdf_path'];
            $data['kode_klasifikasi'] = $data['kode_klasifikasi'] ?: $imported['suggested_kode'];
        } elseif (filled($data['template_html'] ?? null)) {
            $data['template_html'] = $this->sanitizer->sanitize($data['template_html']);
            $data['template_isi'] = $data['template_isi'] ?: $this->sanitizer->toPlainText($data['template_html']);
        }

        unset($data['template_pdf']);
        $data['slug'] = $this->generateUniqueSlug($data['nama']);
        $data['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;

        JenisSurat::create($data);

        return redirect()->route('admin.jenis-surat.index')
            ->with('success', 'Jenis surat dibuat.');
    }

    public function edit(JenisSurat $jenisSurat): View
    {
        return view('admin.jenis-surat.edit', ['jenis' => $jenisSurat]);
    }

    public function update(Request $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:32'],
            'deskripsi' => ['nullable', 'string'],
            'persyaratan' => ['nullable', 'array'],
            'persyaratan.*' => ['string', 'max:100'],
            'template_isi' => ['nullable', 'string'],
            'template_html' => ['nullable', 'string'],
            'template_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'form_fields' => ['nullable', 'array'],
            'template_settings' => ['nullable', 'array'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('template_pdf')) {
            $oldPdf = $jenisSurat->source_pdf_path;
            $imported = $this->pdfImporter->importFromUploadedPdf($request->file('template_pdf'));
            $data['template_html'] = $imported['template_html'];
            $data['template_isi'] = $imported['template_isi'];
            $data['form_fields'] = $imported['form_fields'];
            $data['template_settings'] = $imported['template_settings'];
            $data['source_pdf_path'] = $imported['source_pdf_path'];
            $data['kode_klasifikasi'] = $data['kode_klasifikasi'] ?: ($jenisSurat->kode_klasifikasi ?: $imported['suggested_kode']);

            if ($oldPdf && Storage::disk('public')->exists($oldPdf)) {
                Storage::disk('public')->delete($oldPdf);
            }
        } elseif (array_key_exists('template_html', $data) && filled($data['template_html'])) {
            $data['template_html'] = $this->sanitizer->sanitize($data['template_html']);
            $data['template_isi'] = $data['template_isi'] ?: $this->sanitizer->toPlainText($data['template_html']);
        }

        unset($data['template_pdf']);
        $data['slug'] = $this->generateUniqueSlug($data['nama'], $jenisSurat->id);
        $data['aktif'] = $request->boolean('aktif');

        $jenisSurat->update($data);

        return redirect()->route('admin.jenis-surat.index')
            ->with('success', 'Jenis surat diperbarui.');
    }

    public function destroy(JenisSurat $jenisSurat): RedirectResponse
    {
        try {
            $sourcePdf = $jenisSurat->source_pdf_path;
            $jenisSurat->delete();

            if ($sourcePdf && Storage::disk('public')->exists($sourcePdf)) {
                Storage::disk('public')->delete($sourcePdf);
            }

            return back()->with('success', 'Jenis surat berhasil dihapus.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Jenis surat tidak dapat dihapus karena masih digunakan oleh pengajuan surat.');
        }
    }

    /**
     * Stream pratinjau PDF DomPDF asli dari template jenis surat tersimpan.
     */
    public function previewPdf(JenisSurat $jenisSurat): Response
    {
        return $this->suratService->renderStudioSamplePdf($jenisSurat);
    }

    /**
     * Stream pratinjau PDF DomPDF asli secara live dari editor visual Admin.
     */
    public function previewLive(Request $request): Response
    {
        $validated = $request->validate([
            'jenis_id' => ['nullable', 'integer', 'exists:jenis_surat,id'],
            'nama' => ['nullable', 'string', 'max:100'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:32'],
            'template_html' => ['nullable', 'string'],
            'template_settings' => ['nullable', 'array'],
            'form_fields' => ['nullable', 'array'],
            'sample_pemohon' => ['nullable', 'array'],
            'sample_isian' => ['nullable', 'array'],
        ]);

        $baseJenis = ! empty($validated['jenis_id'])
            ? JenisSurat::find((int) $validated['jenis_id'])
            : null;

        return $this->suratService->renderStudioSamplePdf(
            baseJenis: $baseJenis,
            overrideNama: $validated['nama'] ?? null,
            overrideKode: $validated['kode_klasifikasi'] ?? null,
            overrideHtml: $validated['template_html'] ?? null,
            overrideSettings: $validated['template_settings'] ?? null,
            overrideFormFields: $validated['form_fields'] ?? null,
            sampleIsian: $validated['sample_isian'] ?? [],
            samplePemohon: $validated['sample_pemohon'] ?? [],
        );
    }

    private function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($nama);
        $slug = $baseSlug;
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
}
