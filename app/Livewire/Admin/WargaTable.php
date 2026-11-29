<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\Keluarga;
use App\Models\MutasiWarga;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class WargaTable extends Component
{
    use WithPagination;
    use WithSigapAlerts;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'rt')]
    public string $rtFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public bool $showMutasiModal = false;

    public ?int $editingId = null;

    public ?int $detailId = null;

    public ?int $deleteId = null;

    public string $deleteName = '';

    public string $nik = '';

    public string $nama_lengkap = '';

    public string $jenis_kelamin = 'L';

    public string $tanggal_lahir = '';

    public string $tempat_lahir = '';

    public string $agama = 'Islam';

    public string $pekerjaan = '';

    public string $status_keluarga = 'kepala_keluarga';

    public string $status_kependudukan = 'aktif';

    public string $rt_id = '';

    public string $keluarga_id = '';

    public string $no_hp = '';

    public string $alamat = '';

    public ?int $mutasiWargaId = null;

    public string $mutasiWargaNama = '';

    public string $mutasiTipe = 'pindah_keluar';

    public string $mutasiTanggal = '';

    public string $mutasiKeterangan = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRtFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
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
        $warga = Warga::findOrFail($id);

        $this->editingId = $warga->id;
        $this->nik = (string) $warga->nik;
        $this->nama_lengkap = $warga->nama_lengkap;
        $this->jenis_kelamin = $warga->jenis_kelamin;
        $this->tanggal_lahir = $warga->tanggal_lahir?->format('Y-m-d') ?? '';
        $this->tempat_lahir = $warga->tempat_lahir ?? '';
        $this->agama = $warga->agama ?? '';
        $this->pekerjaan = $warga->pekerjaan ?? '';
        $this->status_keluarga = $warga->status_keluarga ?? 'kepala_keluarga';
        $this->status_kependudukan = $warga->status_kependudukan ?? 'aktif';
        $this->rt_id = $warga->rt_id ? (string) $warga->rt_id : '';
        $this->keluarga_id = $warga->keluarga_id ? (string) $warga->keluarga_id : '';
        $this->no_hp = $warga->no_hp ?? '';
        $this->alamat = $warga->alamat ?? '';
        $this->showFormModal = true;
    }

    public function openDetailModal(int $id): void
    {
        $warga = Warga::findOrFail($id);
        $this->detailId = $warga->id;
        $this->showDetailModal = true;

        if (Auth::user()?->hasAnyRole(['admin', 'kepala_desa'])) {
            Log::info('Akses NIK lengkap warga di modal detail', [
                'user_id' => Auth::id(),
                'warga_id' => $warga->id,
            ]);

            activity('akses_nik')
                ->performedOn($warga)
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'ip_address' => request()->ip()])
                ->log('Melihat NIK lengkap');
        }
    }

    public function openMutasiModal(int $id): void
    {
        $this->resetValidation();
        $warga = Warga::findOrFail($id);
        $this->mutasiWargaId = $warga->id;
        $this->mutasiWargaNama = $warga->nama_lengkap;
        $this->mutasiTipe = 'pindah_keluar';
        $this->mutasiTanggal = now()->format('Y-m-d');
        $this->mutasiKeterangan = '';
        $this->showMutasiModal = true;
    }

    public function saveMutasi(): void
    {
        if (! $this->mutasiWargaId) {
            return;
        }

        $validated = $this->validate([
            'mutasiTipe' => ['required', Rule::in(['lahir', 'wafat', 'pindah_masuk', 'pindah_keluar'])],
            'mutasiTanggal' => ['required', 'date'],
            'mutasiKeterangan' => ['nullable', 'string', 'max:500'],
        ]);

        MutasiWarga::create([
            'warga_id' => $this->mutasiWargaId,
            'tipe' => $validated['mutasiTipe'],
            'tanggal' => $validated['mutasiTanggal'],
            'keterangan' => $validated['mutasiKeterangan'] !== '' ? $validated['mutasiKeterangan'] : null,
            'user_id' => Auth::id(),
        ]);

        $nama = $this->mutasiWargaNama;
        $this->closeModals();
        $this->toastSuccess("Mutasi kependudukan {$nama} berhasil dicatat.");
    }

    public function save(): void
    {
        $editingId = $this->editingId;

        $validated = $this->validate([
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail) use ($editingId): void {
                    $exists = Warga::query()
                        ->where('nik_hash', hash('sha256', (string) $value))
                        ->when($editingId !== null, fn ($q) => $q->where('id', '!=', $editingId))
                        ->exists();

                    if ($exists) {
                        $fail('NIK tersebut sudah terdaftar.');
                    }
                },
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'agama' => ['nullable', 'string', 'max:32'],
            'pekerjaan' => ['nullable', 'string', 'max:64'],
            'status_keluarga' => ['required', Rule::in(['kepala_keluarga', 'istri', 'anak', 'lainnya'])],
            'status_kependudukan' => ['required', Rule::in(['aktif', 'wafat', 'pindah'])],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'keluarga_id' => ['nullable', 'exists:keluarga,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
        ]);

        $payload = [
            'nik' => $validated['nik'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'tempat_lahir' => $validated['tempat_lahir'] !== '' ? $validated['tempat_lahir'] : null,
            'agama' => $validated['agama'] !== '' ? $validated['agama'] : null,
            'pekerjaan' => $validated['pekerjaan'] !== '' ? $validated['pekerjaan'] : null,
            'status_keluarga' => $validated['status_keluarga'],
            'status_kependudukan' => $validated['status_kependudukan'],
            'rt_id' => $validated['rt_id'] !== '' ? (int) $validated['rt_id'] : null,
            'keluarga_id' => $validated['keluarga_id'] !== '' ? (int) $validated['keluarga_id'] : null,
            'no_hp' => $validated['no_hp'] !== '' ? $validated['no_hp'] : null,
            'alamat' => $validated['alamat'] !== '' ? $validated['alamat'] : null,
        ];

        if ($this->editingId) {
            $warga = Warga::findOrFail($this->editingId);
            $warga->update($payload);
            $this->closeModals();
            $this->toastSuccess("Data warga {$warga->nama_lengkap} berhasil diperbarui.");

            return;
        }

        $warga = Warga::create($payload);
        $this->closeModals();
        $this->toastSuccess("Warga {$warga->nama_lengkap} berhasil ditambahkan.");
    }

    public function confirmDelete(int $id): void
    {
        $warga = Warga::findOrFail($id);
        $this->deleteId = $warga->id;
        $this->deleteName = $warga->nama_lengkap;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmed(): void
    {
        if (! $this->deleteId) {
            return;
        }

        $warga = Warga::findOrFail($this->deleteId);
        $nama = $warga->nama_lengkap;
        $warga->delete();

        $this->closeModals();
        $this->toastSuccess("Data warga {$nama} berhasil dihapus.");
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDetailModal = false;
        $this->showDeleteModal = false;
        $this->showMutasiModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->detailId = null;
        $this->deleteId = null;
        $this->deleteName = '';
        $this->mutasiWargaId = null;
        $this->mutasiWargaNama = '';
        $this->mutasiTipe = 'pindah_keluar';
        $this->mutasiTanggal = '';
        $this->mutasiKeterangan = '';
        $this->nik = '';
        $this->nama_lengkap = '';
        $this->jenis_kelamin = 'L';
        $this->tanggal_lahir = '';
        $this->tempat_lahir = '';
        $this->agama = 'Islam';
        $this->pekerjaan = '';
        $this->status_keluarga = 'kepala_keluarga';
        $this->status_kependudukan = 'aktif';
        $this->rt_id = '';
        $this->keluarga_id = '';
        $this->no_hp = '';
        $this->alamat = '';
    }

    public function render(): View
    {
        $trimmed = trim($this->search);
        $searchHash = $trimmed !== '' ? hash('sha256', $trimmed) : null;

        $warga = Warga::query()
            ->with(['rt', 'keluarga'])
            ->when($trimmed !== '', function ($query) use ($trimmed, $searchHash): void {
                $term = '%'.$trimmed.'%';
                $query->where(function ($sub) use ($term, $searchHash): void {
                    $sub->where('nama_lengkap', 'like', $term)
                        ->orWhere('nik_hash', $searchHash)
                        ->orWhereHas('keluarga', fn ($q) => $q->where('no_kk_hash', $searchHash));
                });
            })
            ->when($this->rtFilter !== '', fn ($q) => $q->where('rt_id', (int) $this->rtFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status_kependudukan', $this->statusFilter))
            ->latest()
            ->paginate(15);

        $detailWarga = $this->detailId
            ? Warga::with(['rt', 'keluarga', 'mutasi.user'])->find($this->detailId)
            : null;

        return view('livewire.admin.warga-table', [
            'warga' => $warga,
            'detailWarga' => $detailWarga,
            'canViewFullNik' => Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'keluargaList' => Keluarga::with('rt')->orderByDesc('id')->get(),
        ]);
    }
}
