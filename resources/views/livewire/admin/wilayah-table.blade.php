<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <div class="relative flex-1 max-w-sm">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama atau kode wilayah..."
                    class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            <select
                wire:model.live="tipeFilter"
                class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
                <option value="">Semua Tingkat</option>
                <option value="desa">Desa</option>
                <option value="dusun">Dusun</option>
                <option value="rw">RW</option>
                <option value="rt">RT</option>
            </select>
        </div>

        <x-button :href="route('admin.wilayah.create')" variant="primary" size="md" icon="plus">
            Tambah Wilayah (Studio Peta)
        </x-button>
    </div>

    <x-card :flush="true">
        @if ($wilayah->isEmpty())
            <x-empty-state icon="map-pin" title="Belum ada data wilayah" description="Tambahkan data Desa, Dusun, RW, atau RT beserta GeoJSON." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">Nama Wilayah</th>
                            <th class="px-6 py-3.5">Tingkat</th>
                            <th class="px-6 py-3.5">Induk</th>
                            <th class="px-6 py-3.5">Kode</th>
                            <th class="px-6 py-3.5">GeoJSON</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($wilayah as $item)
                            <tr wire:key="wilayah-row-{{ $item->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4 font-semibold text-ink">{{ $item->nama }}</td>
                                <td class="px-6 py-4"><x-badge tone="primary">{{ strtoupper($item->tipe) }}</x-badge></td>
                                <td class="px-6 py-4 text-ink-soft">{{ $item->parent?->nama ?? '-' }}</td>
                                <td class="px-6 py-4 font-mono text-xs text-ink-soft tabular-nums">{{ $item->kode ?? '-' }}</td>
                                <td class="px-6 py-4">
                                    <x-badge :tone="$item->geojson ? 'success' : 'neutral'">{{ $item->geojson ? 'Tersedia' : 'Kosong' }}</x-badge>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button :href="route('admin.wilayah.edit', $item)" variant="outline" size="sm" icon="map-pin">Edit Peta</x-button>
                                        <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10 hover:text-danger">Hapus</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-primary/[0.06]">
                @foreach ($wilayah as $item)
                    <div wire:key="wilayah-card-{{ $item->id }}" class="p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-ink">{{ $item->nama }}</span>
                            <x-badge tone="primary">{{ strtoupper($item->tipe) }}</x-badge>
                        </div>
                        <p class="text-xs text-ink-soft">Induk: {{ $item->parent?->nama ?? '-' }} · Kode: {{ $item->kode ?? '-' }}</p>
                        <div class="flex items-center gap-2 pt-1">
                            <x-button :href="route('admin.wilayah.edit', $item)" variant="outline" size="sm" class="flex-1">Edit Peta</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Wilayah' : 'Tambah Wilayah Baru'" maxWidth="xl">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Tingkat Wilayah <span class="text-danger">*</span></label>
                    <select wire:model="tipe" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="desa">Desa</option>
                        <option value="dusun">Dusun</option>
                        <option value="rw">RW</option>
                        <option value="rt">RT</option>
                    </select>
                    @error('tipe') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Wilayah Induk</label>
                    <select wire:model="parent_id" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="">Tanpa Induk (Tingkat Desa)</option>
                        @foreach ($parents as $parent)
                            <option value="{{ $parent->id }}">[{{ strtoupper($parent->tipe) }}] {{ $parent->nama }}</option>
                        @endforeach
                    </select>
                    @error('parent_id') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Nama Wilayah <span class="text-danger">*</span></label>
                    <input type="text" wire:model="nama" placeholder="Contoh: RT 01" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('nama') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Kode Wilayah</label>
                    <input type="text" wire:model="kode" placeholder="Contoh: RT-01" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('kode') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-semibold text-ink">Editor Peta Batas Wilayah &amp; GeoJSON (Polygon / MultiPolygon)</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="window.SigapWilayahEditor?.startDraw()" class="px-3 py-1.5 rounded-full bg-primary-light text-primary text-xs font-semibold hover:bg-primary-light/80 cursor-pointer">
                            Gambar Polygon
                        </button>
                        <label class="px-3 py-1.5 rounded-full bg-white ring-1 ring-primary/[0.12] text-xs font-semibold text-ink hover:bg-primary-softer cursor-pointer">
                            Import .geojson
                            <input type="file" accept=".geojson,.json" onchange="window.SigapWilayahEditor?.importFile(event)" class="sr-only">
                        </label>
                        <button type="button" onclick="window.SigapWilayahEditor?.clearGeojson()" class="px-3 py-1.5 rounded-full bg-danger/10 text-danger text-xs font-semibold hover:bg-danger/20 cursor-pointer">
                            Clear
                        </button>
                    </div>
                </div>

                <div wire:ignore id="wilayah-map-editor" class="w-full h-56 rounded-2xl ring-1 ring-primary/[0.12] bg-primary-softer overflow-hidden"></div>

                <textarea id="wilayah-geojson-input" wire:model="geojson" rows="4" placeholder='{"type":"Polygon","coordinates":[[[110.1,-7.1],[110.2,-7.1],[110.2,-7.2],[110.1,-7.1]]]}' class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] font-mono text-xs focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
                @error('geojson') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" wire:loading.attr="disabled" variant="primary" size="md" icon="save">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Wilayah' }}</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Wilayah?" maxWidth="md">
        <p class="text-sm text-ink-soft">
            Apakah Anda yakin ingin menghapus wilayah <strong class="text-ink">{{ $deleteName }}</strong>?
        </p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteConfirmed" wire:loading.attr="disabled" variant="danger" size="md">Ya, Hapus</x-button>
        </div>
    </x-modal>
</div>
