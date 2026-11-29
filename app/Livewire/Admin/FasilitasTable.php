<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\FasilitasDesa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class FasilitasTable extends Component
{
    use WithFileUploads;
    use WithPagination;
    use WithSigapAlerts;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'kategori')]
    public string $kategoriFilter = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deleteId = null;

    public string $deleteName = '';

    public string $nama = '';

    public string $kategori = 'umum';

    public string $deskripsi = '';

    public string $latitude = '';

    public string $longitude = '';

    public string $alamat = '';

    public mixed $foto = null;

    public ?string $existingFoto = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedKategoriFilter(): void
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
        $item = FasilitasDesa::findOrFail($id);

        $this->editingId = $item->id;
        $this->nama = $item->nama;
        $this->kategori = $item->kategori;
        $this->deskripsi = $item->deskripsi ?? '';
        $this->latitude = $item->latitude !== null ? (string) $item->latitude : '';
        $this->longitude = $item->longitude !== null ? (string) $item->longitude : '';
        $this->alamat = $item->alamat ?? '';
        $this->existingFoto = $item->foto;
        $this->foto = null;
        $this->showFormModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(['pendidikan', 'kesehatan', 'ibadah', 'olahraga', 'umum'])],
            'deskripsi' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'alamat' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $payload = [
            'nama' => $validated['nama'],
            'kategori' => $validated['kategori'],
            'deskripsi' => $validated['deskripsi'] !== '' ? $validated['deskripsi'] : null,
            'latitude' => $validated['latitude'] !== '' ? (float) $validated['latitude'] : null,
            'longitude' => $validated['longitude'] !== '' ? (float) $validated['longitude'] : null,
            'alamat' => $validated['alamat'] !== '' ? $validated['alamat'] : null,
        ];

        if ($this->foto) {
            $ext = strtolower($this->foto->getClientOriginalExtension() ?: 'jpg');
            $filename = sprintf('fasilitas-%d-%s.%s', time(), Str::lower(Str::random(5)), $ext);
            $payload['foto'] = $this->foto->storeAs('fasilitas', $filename, 'public');
        }

        if ($this->editingId) {
            $item = FasilitasDesa::findOrFail($this->editingId);
            $oldFoto = $item->foto;
            $item->update($payload);

            if (isset($payload['foto']) && $oldFoto && $oldFoto !== $payload['foto'] && Storage::disk('public')->exists($oldFoto)) {
                Storage::disk('public')->delete($oldFoto);
            }

            $this->closeModals();
            $this->toastSuccess("Fasilitas {$item->nama} berhasil diperbarui.");

            return;
        }

        $item = FasilitasDesa::create($payload);
        $this->closeModals();
        $this->toastSuccess("Fasilitas {$item->nama} berhasil ditambahkan.");
    }

    public function confirmDelete(int $id): void
    {
        $item = FasilitasDesa::findOrFail($id);
        $this->deleteId = $item->id;
        $this->deleteName = $item->nama;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmed(): void
    {
        if (! $this->deleteId) {
            return;
        }

        $item = FasilitasDesa::findOrFail($this->deleteId);
        $nama = $item->nama;
        $fotoPath = $item->foto;
        $item->delete();

        if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
            Storage::disk('public')->delete($fotoPath);
        }

        $this->closeModals();
        $this->toastSuccess("Fasilitas {$nama} berhasil dihapus.");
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
        $this->kategori = 'umum';
        $this->deskripsi = '';
        $this->latitude = '';
        $this->longitude = '';
        $this->alamat = '';
        $this->foto = null;
        $this->existingFoto = null;
    }

    public function render(): View
    {
        $fasilitas = FasilitasDesa::query()
            ->when($this->search !== '', fn ($q) => $q->where('nama', 'like', '%'.$this->search.'%'))
            ->when($this->kategoriFilter !== '', fn ($q) => $q->where('kategori', $this->kategoriFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.fasilitas-table', compact('fasilitas'));
    }
}
