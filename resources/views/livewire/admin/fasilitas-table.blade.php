<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <div class="relative flex-1 max-w-sm">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari fasilitas desa..." class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30">
            </div>
            <select wire:model.live="kategoriFilter" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Kategori</option>
                <option value="pendidikan">Pendidikan</option>
                <option value="kesehatan">Kesehatan</option>
                <option value="ibadah">Ibadah</option>
                <option value="olahraga">Olahraga</option>
                <option value="umum">Umum</option>
            </select>
        </div>

        <x-button type="button" wire:click="openCreateModal" variant="primary" size="md" icon="plus" class="w-full sm:w-auto">
            Tambah Fasilitas
        </x-button>
    </div>

    <x-card :flush="true">
        @if ($fasilitas->isEmpty())
            <x-empty-state icon="building-2" title="Belum ada fasilitas umum" description="Tambahkan lokasi sekolah, pos kesehatan, tempat ibadah, atau fasilitas umum lainnya." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">Nama Fasilitas</th>
                            <th class="px-6 py-3.5">Kategori</th>
                            <th class="px-6 py-3.5">Alamat</th>
                            <th class="px-6 py-3.5">Koordinat</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($fasilitas as $item)
                            <tr wire:key="fasilitas-row-{{ $item->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4 font-semibold text-ink">{{ $item->nama }}</td>
                                <td class="px-6 py-4"><x-badge tone="primary">{{ ucfirst($item->kategori) }}</x-badge></td>
                                <td class="px-6 py-4 text-xs text-ink-soft">{{ $item->alamat ?? '-' }}</td>
                                <td class="px-6 py-4 font-mono text-xs text-ink-soft tabular-nums">
                                    {{ ($item->latitude && $item->longitude) ? "{$item->latitude}, {$item->longitude}" : '-' }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" icon="pencil">Edit</x-button>
                                        <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Hapus</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-primary/[0.06]">
                @foreach ($fasilitas as $item)
                    <div wire:key="fasilitas-card-{{ $item->id }}" class="p-4 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-ink">{{ $item->nama }}</p>
                                <p class="text-xs text-ink-soft mt-0.5">{{ $item->alamat ?? '-' }}</p>
                            </div>
                            <x-badge tone="primary">{{ ucfirst($item->kategori) }}</x-badge>
                        </div>
                        <p class="font-mono text-xs text-ink-soft tabular-nums">
                            {{ ($item->latitude && $item->longitude) ? "{$item->latitude}, {$item->longitude}" : 'Koordinat belum diisi' }}
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" icon="pencil" class="flex-1">Edit</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($fasilitas->hasPages())
                <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $fasilitas->links() }}</div>
            @endif
        @endif
    </x-card>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Fasilitas Desa' : 'Tambah Fasilitas Desa'" maxWidth="xl">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Nama Fasilitas <span class="text-danger">*</span></label>
                    <input type="text" wire:model="nama" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('nama') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Kategori <span class="text-danger">*</span></label>
                    <select wire:model="kategori" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="pendidikan">Pendidikan</option>
                        <option value="kesehatan">Kesehatan</option>
                        <option value="ibadah">Ibadah</option>
                        <option value="olahraga">Olahraga</option>
                        <option value="umum">Umum</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Latitude</label>
                    <input type="number" step="any" wire:model="latitude" placeholder="-7.150975" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Longitude</label>
                    <input type="number" step="any" wire:model="longitude" placeholder="110.140259" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Alamat</label>
                <input type="text" wire:model="alamat" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Foto (Opsional)</label>
                <input type="file" wire:model="foto" accept="image/*" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Deskripsi</label>
                <textarea wire:model="deskripsi" rows="2" class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Fasilitas' }}</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Fasilitas Desa?" maxWidth="md">
        <p class="text-sm text-ink-soft">Hapus fasilitas <strong class="text-ink">{{ $deleteName }}</strong>?</p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteConfirmed" variant="danger" size="md">Ya, Hapus</x-button>
        </div>
    </x-modal>
</div>
