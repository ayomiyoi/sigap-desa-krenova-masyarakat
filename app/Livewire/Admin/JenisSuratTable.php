<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\JenisSurat;
use App\Services\PdfTemplateImporterService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class JenisSuratTable extends Component
{
    use WithFileUploads;
    use WithSigapAlerts;

    #[Url(as: 'q')]
    public string $search = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public bool $showPreviewModal = false;

    public ?int $editingId = null;

    public ?int $deleteId = null;

    public string $deleteName = '';

    public ?int $previewId = null;

    public string $previewTitle = '';

    public string $previewKode = '';

    public int $previewFieldsCount = 0;

    public string $nama = '';

    public string $kode_klasifikasi = '';

    public string $deskripsi = '';

    /** @var array<int, string> */
    public array $persyaratan = ['Fotokopi KTP', 'Fotokopi KK'];

    public string $template_isi = '';

    public bool $aktif = true;

    public mixed $pdfTemplateFile = null;

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $item = JenisSurat::findOrFail($id);

        $this->editingId = $item->id;
        $this->nama = $item->nama;
        $this->kode_klasifikasi = $item->kode_klasifikasi ?? '';
        $this->deskripsi = $item->deskripsi ?? '';
        $this->persyaratan = count($item->persyaratan ?? []) > 0 ? array_values($item->persyaratan) : [''];
        $this->template_isi = $item->template_isi ?? '';
        $this->aktif = (bool) $item->aktif;
        $this->pdfTemplateFile = null;
        $this->showFormModal = true;
    }

    public function openPreviewModal(int $id): void
    {
        $item = JenisSurat::findOrFail($id);
        $this->previewId = $item->id;
        $this->previewTitle = $item->nama;
        $this->previewKode = $item->kode_klasifikasi ?: '470';
        $this->previewFieldsCount = count($item->effectiveFormFields());
        $this->showPreviewModal = true;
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

    public function save(): void
    {
        $validated = $this->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:32'],
            'deskripsi' => ['nullable', 'string'],
            'persyaratan' => ['nullable', 'array'],
            'persyaratan.*' => ['nullable', 'string', 'max:100'],
            'template_isi' => ['nullable', 'string'],
            'pdfTemplateFile' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'aktif' => ['boolean'],
        ]);

        $cleanPersyaratan = array_values(array_filter(
            array_map(static fn (?string $item): string => trim((string) $item), $validated['persyaratan'] ?? []),
            static fn (string $item): bool => $item !== ''
        ));

        $payload = [
            'nama' => $validated['nama'],
            'slug' => $this->generateUniqueSlug($validated['nama'], $this->editingId),
            'kode_klasifikasi' => ($validated['kode_klasifikasi'] ?? '') !== '' ? $validated['kode_klasifikasi'] : null,
            'deskripsi' => $validated['deskripsi'] !== '' ? $validated['deskripsi'] : null,
            'persyaratan' => $cleanPersyaratan,
            'template_isi' => $validated['template_isi'] !== '' ? $validated['template_isi'] : null,
            'aktif' => $this->aktif,
        ];

        $importedFieldsCount = 0;

        if ($this->pdfTemplateFile) {
            try {
                $imported = app(PdfTemplateImporterService::class)->importFromUploadedPdf($this->pdfTemplateFile);
                $payload['template_html'] = $imported['template_html'];
                $payload['template_isi'] = $imported['template_isi'];
                $payload['form_fields'] = $imported['form_fields'];
                $payload['template_settings'] = $imported['template_settings'];
                $payload['source_pdf_path'] = $imported['source_pdf_path'];
                $payload['kode_klasifikasi'] = $payload['kode_klasifikasi'] ?: $imported['suggested_kode'];
                $importedFieldsCount = count($imported['form_fields']);
            } catch (Throwable $e) {
                $this->toastError($e->getMessage());

                return;
            }
        }

        if ($this->editingId) {
            $jenis = JenisSurat::findOrFail($this->editingId);
            $oldPdf = $jenis->source_pdf_path;
            $jenis->update($payload);

            if (isset($payload['source_pdf_path']) && $oldPdf && $oldPdf !== $payload['source_pdf_path'] && Storage::disk('public')->exists($oldPdf)) {
                Storage::disk('public')->delete($oldPdf);
            }

            $this->closeModals();
            $this->toastSuccess("Jenis surat {$jenis->nama} berhasil diperbarui.");

            return;
        }

        $jenis = JenisSurat::create($payload);
        $this->closeModals();

        if ($importedFieldsCount > 0) {
            $this->toastSuccess("Jenis surat {$jenis->nama} dibuat dari PDF ({$importedFieldsCount} kolom form otomatis siap pakai).");
        } else {
            $this->toastSuccess("Jenis surat {$jenis->nama} berhasil ditambahkan.");
        }
    }

    public function toggleAktif(int $id): void
    {
        $item = JenisSurat::findOrFail($id);
        $item->update(['aktif' => ! $item->aktif]);

        if ($item->aktif) {
            $this->toastSuccess("Jenis surat {$item->nama} diaktifkan.");
        } else {
            $this->toastInfo("Jenis surat {$item->nama} dinonaktifkan.");
        }
    }

    public function confirmDelete(int $id): void
    {
        $item = JenisSurat::findOrFail($id);
        $this->deleteId = $item->id;
        $this->deleteName = $item->nama;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmed(): void
    {
        if ($this->deleteId === null) {
            return;
        }

        try {
            $item = JenisSurat::findOrFail($this->deleteId);
            $nama = $item->nama;
            $sourcePdf = $item->source_pdf_path;
            $item->delete();

            if ($sourcePdf && Storage::disk('public')->exists($sourcePdf)) {
                Storage::disk('public')->delete($sourcePdf);
            }

            $this->closeModals();
            $this->toastSuccess("Jenis surat {$nama} berhasil dihapus.");
        } catch (Throwable $e) {
            $this->closeModals();
            $this->toastError('Jenis surat tidak dapat dihapus karena masih digunakan oleh pengajuan surat.');
        }
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->showPreviewModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->deleteId = null;
        $this->deleteName = '';
        $this->previewId = null;
        $this->previewTitle = '';
        $this->previewKode = '';
        $this->previewFieldsCount = 0;
        $this->nama = '';
        $this->kode_klasifikasi = '';
        $this->deskripsi = '';
        $this->persyaratan = ['Fotokopi KTP', 'Fotokopi KK'];
        $this->template_isi = '';
        $this->pdfTemplateFile = null;
        $this->aktif = true;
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

    public function render(): View
    {
        $jenis = JenisSurat::query()
            ->when($this->search !== '', fn ($q) => $q->where('nama', 'like', '%'.$this->search.'%'))
            ->latest()
            ->get();

        return view('livewire.admin.jenis-surat-table', compact('jenis'));
    }
}
