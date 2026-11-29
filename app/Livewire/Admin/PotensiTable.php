<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\PotensiDesa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PotensiTable extends Component
{
    use WithFileUploads;
    use WithPagination;
    use WithSigapAlerts;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'tipe')]
    public string $tipeFilter = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deleteId = null;

    public string $deleteName = '';

    public string $nama = '';

    public string $tipe = 'wisata';

    public string $deskripsi = '';

    public string $latitude = '';

    public string $longitude = '';

    public string $kontak = '';

    public bool $aktif = true;

    public mixed $foto = null;

    public ?string $existingFoto = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTipeFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $item = PotensiDesa::findOrFail($id);

        $this->editingId = $item->id;
        $this->nama = $item->nama;
        $this->tipe = $item->tipe;
        $this->deskripsi = $item->deskripsi ?? '';
        $this->latitude = $item->latitude !== null ? (string) $item->latitude : '';
        $this->longitude = $item->longitude !== null ? (string) $item->longitude : '';
        $this->kontak = $item->kontak ?? '';
        $this->aktif = (bool) $item->aktif;
        $this->existingFoto = $item->foto;
        $this->foto = null;
        $this->showFormModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tipe' => ['required', Rule::in(['wisata', 'umkm', 'pertanian', 'budaya'])],
            'deskripsi' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'kontak' => ['nullable', 'string', 'max:64'],
            'aktif' => ['boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $payload = [
            'nama' => $validated['nama'],
            'tipe' => $validated['tipe'],
            'deskripsi' => $validated['deskripsi'] !== '' ? $validated['deskripsi'] : null,
            'latitude' => $validated['latitude'] !== '' ? (float) $validated['latitude'] : null,
            'longitude' => $validated['longitude'] !== '' ? (float) $validated['longitude'] : null,
            'kontak' => $validated['kontak'] !== '' ? $validated['kontak'] : null,
            'aktif' => $this->aktif,
        ];

        if ($this->foto) {
            $ext = strtolower($this->foto->getClientOriginalExtension() ?: 'jpg');
            $filename = sprintf('potensi-%d-%s.%s', time(), Str::lower(Str::random(5)), $ext);
            $payload['foto'] = $this->foto->storeAs('potensi', $filename, 'public');
        }

        if ($this->editingId) {
            $item = PotensiDesa::findOrFail($this->editingId);
            $oldFoto = $item->foto;
            $item->update($payload);

            if (isset($payload['foto']) && $oldFoto && $oldFoto !== $payload['foto'] && Storage::disk('public')->exists($oldFoto)) {
                Storage::disk('public')->delete($oldFoto);
            }

            $this->closeModals();
            $this->toastSuccess("Potensi desa {$item->nama} berhasil diperbarui.");

            return;
        }

        $item = PotensiDesa::create($payload);
        $this->closeModals();
        $this->toastSuccess("Potensi desa {$item->nama} berhasil ditambahkan.");
    }

    public function confirmDelete(int $id): void
    {
        $item = PotensiDesa::findOrFail($id);
        $this->deleteId = $item->id;
        $this->deleteName = $item->nama;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmed(): void
    {
        if (! $this->deleteId) {
            return;
        }

        $item = PotensiDesa::findOrFail($this->deleteId);
        $nama = $item->nama;
        $fotoPath = $item->foto;
        $item->delete();

        if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
            Storage::disk('public')->delete($fotoPath);
        }

        $this->closeModals();
        $this->toastSuccess("Potensi desa {$nama} berhasil dihapus.");
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->deleteId = null;
        $this->deleteName = '';
        $this->nama = '';
        $this->tipe = 'wisata';
        $this->deskripsi = '';
        $this->latitude = '';
        $this->longitude = '';
        $this->kontak = '';
        $this->aktif = true;
        $this->foto = null;
        $this->existingFoto = null;
    }

    public function render(): View
    {
        $potensi = PotensiDesa::query()
            ->when($this->search !== '', fn ($q) => $q->where('nama', 'like', '%'.$this->search.'%'))
            ->when($this->tipeFilter !== '', fn ($q) => $q->where('tipe', $this->tipeFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.potensi-table', compact('potensi'));
    }
}
