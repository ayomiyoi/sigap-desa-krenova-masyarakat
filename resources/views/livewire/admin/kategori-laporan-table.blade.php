<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-sm">
            <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari kategori laporan..."
                class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
        </div>

        <x-button type="button" wire:click="openCreateModal" variant="primary" size="md" icon="plus">
            Tambah Kategori
        </x-button>
    </div>

    <x-card :flush="true">
        @if ($kategori->isEmpty())
            <x-empty-state icon="clipboard-list" title="Belum ada kategori laporan" description="Tambahkan kategori seperti Jalan Rusak, Drainase, atau Lampu Jalan." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">Kategori</th>
                            <th class="px-6 py-3.5">Slug</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($kategori as $item)
                            <tr wire:key="kat-row-{{ $item->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-ink">{{ $item->nama }}</div>
                                    @if ($item->deskripsi)
                                        <div class="text-xs text-ink-soft mt-0.5">{{ $item->deskripsi }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-ink-soft">{{ $item->slug }}</td>
                                <td class="px-6 py-4">
                                    <button type="button" wire:click="toggleAktif({{ $item->id }})" class="cursor-pointer">
                                        <x-badge :tone="$item->aktif ? 'success' : 'neutral'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                    </button>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" icon="pencil">Edit</x-button>
                                        <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10 hover:text-danger">Hapus</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-primary/[0.06]">
                @foreach ($kategori as $item)
                    <div wire:key="kat-card-{{ $item->id }}" class="p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-ink">{{ $item->nama }}</span>
                            <button type="button" wire:click="toggleAktif({{ $item->id }})">
                                <x-badge :tone="$item->aktif ? 'success' : 'neutral'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </button>
                        </div>
                        <p class="text-xs text-ink-soft">{{ $item->deskripsi ?: $item->slug }}</p>
                        <div class="flex items-center gap-2 pt-1">
                            <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" class="flex-1">Edit</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Kategori Laporan' : 'Tambah Kategori Laporan'" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" wire:model="nama" placeholder="Contoh: Jalan & Jembatan" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('nama') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Ikon Lucide (Opsional)</label>
                    <input type="text" wire:model="ikon" placeholder="alert-triangle" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('ikon') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Deskripsi</label>
                <textarea wire:model="deskripsi" rows="3" placeholder="Penjelasan singkat kategori laporan..." class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
                @error('deskripsi') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input type="checkbox" wire:model="aktif" class="rounded border-primary/30 text-primary focus:ring-primary/30">
                <span>Kategori aktif</span>
            </label>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" wire:loading.attr="disabled" variant="primary" size="md" icon="save">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Kategori' }}</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Kategori?" maxWidth="md">
        <p class="text-sm text-ink-soft">Hapus kategori <strong class="text-ink">{{ $deleteName }}</strong> dari daftar master?</p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteConfirmed" wire:loading.attr="disabled" variant="danger" size="md">Ya, Hapus</x-button>
        </div>
    </x-modal>
</div>
