<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\Keluarga;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class KeluargaTable extends Component
{
    use WithPagination;
    use WithSigapAlerts;

    #[Url(as: 'q_kk')]
    public string $search = '';

    #[Url(as: 'rt_kk')]
    public string $rtFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $detailId = null;

    public ?int $deleteId = null;

    public string $deleteLabel = '';

    public string $no_kk = '';

    public string $rt_id = '';

    public string $alamat = '';

    public string $kepala_warga_id = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRtFilter(): void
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
        $keluarga = Keluarga::with('anggota')->findOrFail($id);

        $this->editingId = $keluarga->id;
        $this->no_kk = (string) $keluarga->no_kk;
        $this->rt_id = $keluarga->rt_id ? (string) $keluarga->rt_id : '';
        $this->alamat = $keluarga->alamat ?? '';
        $kepala = $keluarga->anggota->firstWhere('status_keluarga', 'kepala_keluarga');
        $this->kepala_warga_id = $kepala ? (string) $kepala->id : '';
        $this->showFormModal = true;
    }

    public function openDetailModal(int $id): void
    {
        $this->detailId = $id;
        $this->showDetailModal = true;

        if (Auth::user()?->hasAnyRole(['admin', 'kepala_desa'])) {
            Log::info('Akses detail Kartu Keluarga lengkap', [
                'user_id' => Auth::id(),
                'keluarga_id' => $id,
            ]);

            if ($keluarga = Keluarga::find($id)) {
                activity('akses_kk')
                    ->performedOn($keluarga)
                    ->causedBy(Auth::user())
                    ->withProperties(['user_id' => Auth::id(), 'ip_address' => request()->ip()])
                    ->log('Melihat nomor Kartu Keluarga lengkap');
            }
        }
    }

    public function save(): void
    {
        $editingId = $this->editingId;

        $validated = $this->validate([
            'no_kk' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail) use ($editingId): void {
                    $exists = Keluarga::query()
                        ->where('no_kk_hash', hash('sha256', (string) $value))
                        ->when($editingId !== null, fn ($q) => $q->where('id', '!=', $editingId))
                        ->exists();

                    if ($exists) {
                        $fail('Nomor Kartu Keluarga sudah terdaftar.');
                    }
                },
            ],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'alamat' => ['nullable', 'string'],
            'kepala_warga_id' => ['nullable', 'exists:warga,id'],
        ]);

        $payload = [
            'no_kk' => $validated['no_kk'],
            'rt_id' => $validated['rt_id'] !== '' ? (int) $validated['rt_id'] : null,
            'alamat' => $validated['alamat'] !== '' ? $validated['alamat'] : null,
        ];

        if ($this->editingId) {
            $keluarga = Keluarga::findOrFail($this->editingId);
            $keluarga->update($payload);
            $msg = 'Data Kartu Keluarga berhasil diperbarui.';
        } else {
            $keluarga = Keluarga::create($payload);
            $msg = 'Kartu Keluarga baru berhasil ditambahkan.';
        }

        if ($validated['kepala_warga_id'] !== '') {
            $kepalaWarga = Warga::find($validated['kepala_warga_id']);
            if ($kepalaWarga) {
                $kepalaWarga->update([
                    'keluarga_id' => $keluarga->id,
                    'status_keluarga' => 'kepala_keluarga',
                    'rt_id' => $keluarga->rt_id ?? $kepalaWarga->rt_id,
                ]);
            }
        }

        $this->closeModals();
        $this->toastSuccess($msg);
    }

    public function confirmDelete(int $id): void
    {
        $keluarga = Keluarga::findOrFail($id);
        $this->deleteId = $keluarga->id;
        $this->deleteLabel = $keluarga->masked_no_kk;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmed(): void
    {
        if (! $this->deleteId) {
            return;
        }

        $keluarga = Keluarga::findOrFail($this->deleteId);
        if ($keluarga->anggota()->exists()) {
            $this->closeModals();
            $this->toastError('Kartu keluarga tidak dapat dihapus karena masih memiliki anggota warga.');

            return;
        }

        $keluarga->delete();
        $this->closeModals();
        $this->toastSuccess('Kartu Keluarga berhasil dihapus.');
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDetailModal = false;
        $this->showDeleteModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->detailId = null;
        $this->deleteId = null;
        $this->deleteLabel = '';
        $this->no_kk = '';
        $this->rt_id = '';
        $this->alamat = '';
        $this->kepala_warga_id = '';
    }

    public function render(): View
    {
        $trimmed = trim($this->search);
        $searchHash = $trimmed !== '' ? hash('sha256', $trimmed) : null;

        $keluarga = Keluarga::query()
            ->with(['rt', 'anggota'])
            ->withCount('anggota')
            ->when($trimmed !== '', function ($query) use ($trimmed, $searchHash): void {
                $term = '%'.$trimmed.'%';
                $query->where(function ($sub) use ($term, $searchHash): void {
                    $sub->where('alamat', 'like', $term)
                        ->orWhere('no_kk_hash', $searchHash)
                        ->orWhereHas('anggota', fn ($q) => $q->where('nama_lengkap', 'like', $term));
                });
            })
            ->when($this->rtFilter !== '', fn ($q) => $q->where('rt_id', (int) $this->rtFilter))
            ->latest()
            ->paginate(15);

        $detailKeluarga = $this->detailId
            ? Keluarga::with(['rt', 'anggota'])->find($this->detailId)
            : null;

        return view('livewire.admin.keluarga-table', [
            'keluarga' => $keluarga,
            'detailKeluarga' => $detailKeluarga,
            'canViewFullKk' => Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'wargaOptions' => Warga::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
        ]);
    }
}
