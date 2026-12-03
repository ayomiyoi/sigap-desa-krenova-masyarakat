<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <div class="relative flex-1 max-w-sm">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari alamat, No. KK, atau anggota..."
                    class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            <select wire:model.live="rtFilter" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua RT</option>
                @foreach ($rtList as $rt)
                    <option value="{{ $rt->id }}">{{ $rt->nama }}</option>
                @endforeach
            </select>
        </div>

        <x-button type="button" wire:click="openCreateModal" variant="primary" size="md" icon="plus" class="w-full sm:w-auto">
            Tambah Kartu Keluarga
        </x-button>
    </div>

    <x-card :flush="true">
        @if ($keluarga->isEmpty())
            <x-empty-state icon="home" title="Belum ada data Kartu Keluarga" description="Tambahkan data Kartu Keluarga beserta wilayah RT." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">No. KK (Tersensor)</th>
                            <th class="px-6 py-3.5">Kepala Keluarga &amp; Alamat</th>
                            <th class="px-6 py-3.5">RT</th>
                            <th class="px-6 py-3.5">Anggota</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($keluarga as $item)
                            @php
                                $kepala = $item->anggota->firstWhere('status_keluarga', 'kepala_keluarga');
                            @endphp
                            <tr wire:key="kk-row-{{ $item->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4 font-mono text-xs text-ink-soft tabular-nums">{{ $item->masked_no_kk }}</td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-ink">{{ $kepala?->nama_lengkap ?? 'Belum ditetapkan' }}</div>
                                    <div class="text-xs text-ink-soft">{{ $item->alamat ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-ink-soft">{{ $item->rt?->nama ?? '-' }}</td>
                                <td class="px-6 py-4"><x-badge tone="primary">{{ $item->anggota_count }} orang</x-badge></td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button type="button" wire:click="openDetailModal({{ $item->id }})" variant="ghost" size="sm" icon="eye">Detail</x-button>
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
                @foreach ($keluarga as $item)
                    @php
                        $kepala = $item->anggota->firstWhere('status_keluarga', 'kepala_keluarga');
                    @endphp
                    <div wire:key="kk-card-{{ $item->id }}" class="p-4 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-ink">{{ $kepala?->nama_lengkap ?? 'Belum ditetapkan' }}</p>
                                <p class="font-mono text-xs text-ink-soft mt-0.5">{{ $item->masked_no_kk }}</p>
                            </div>
                            <x-badge tone="primary">{{ $item->anggota_count }} orang</x-badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-soft">
                            <span>{{ $item->rt?->nama ?? 'RT belum diisi' }}</span>
                            <span aria-hidden="true">&middot;</span>
                            <span class="min-w-0">{{ $item->alamat ?? '-' }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <x-button type="button" wire:click="openDetailModal({{ $item->id }})" variant="ghost" size="sm" icon="eye">Detail</x-button>
                            <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" icon="pencil" class="flex-1">Edit</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($keluarga->hasPages())
                <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $keluarga->links() }}</div>
            @endif
        @endif
    </x-card>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Kartu Keluarga' : 'Tambah Kartu Keluarga'" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Nomor KK (16 Digit) <span class="text-danger">*</span></label>
                <input type="text" wire:model="no_kk" maxlength="16" placeholder="3301xxxxxxxxxxxx" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] font-mono text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                @error('no_kk') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Wilayah RT</label>
                    <select wire:model="rt_id" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="">Pilih RT...</option>
                        @foreach ($rtList as $rt)
                            <option value="{{ $rt->id }}">{{ $rt->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Tetapkan Kepala Keluarga</label>
                    <select wire:model="kepala_warga_id" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="">Atur Nanti</option>
                        @foreach ($wargaOptions as $opt)
                            <option value="{{ $opt->id }}">{{ $opt->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Alamat Kartu Keluarga</label>
                <textarea wire:model="alamat" rows="2" class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan KK' }}</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal :show="$showDetailModal && $detailKeluarga" title="Detail Kartu Keluarga" maxWidth="lg">
        @if ($detailKeluarga)
            <div class="space-y-4 text-sm">
                <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-2">
                    <div class="flex justify-between">
                        <span class="text-ink-soft">No. KK</span>
                        <span class="font-mono font-bold text-ink">{{ $canViewFullKk ? $detailKeluarga->no_kk : $detailKeluarga->masked_no_kk }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-ink-soft">Wilayah RT</span>
                        <span class="text-ink">{{ $detailKeluarga->rt?->nama ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-ink-soft">Alamat</span>
                        <span class="text-ink text-right">{{ $detailKeluarga->alamat ?? '-' }}</span>
                    </div>
                </div>
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-2">ANGGOTA KELUARGA ({{ $detailKeluarga->anggota->count() }})</p>
                    <div class="divide-y divide-primary/[0.06] rounded-2xl ring-1 ring-primary/[0.06] bg-white">
                        @forelse ($detailKeluarga->anggota as $ang)
                            <div class="px-4 py-2.5 flex justify-between items-center text-xs">
                                <span class="font-semibold text-ink">{{ $ang->nama_lengkap }}</span>
                                <x-badge tone="primary">{{ ucwords(str_replace('_', ' ', $ang->status_keluarga)) }}</x-badge>
                            </div>
                        @empty
                            <div class="px-4 py-3 text-xs text-ink-soft">Belum ada anggota terdaftar dalam KK ini.</div>
                        @endforelse
                    </div>
                </div>
                <div class="flex justify-end pt-3 border-t border-primary/[0.06]">
                    <x-button type="button" wire:click="closeModals" variant="outline" size="md">Tutup</x-button>
                </div>
            </div>
        @endif
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Kartu Keluarga?" maxWidth="md">
        <p class="text-sm text-ink-soft">Hapus Kartu Keluarga <strong class="font-mono text-ink">{{ $deleteLabel }}</strong>?</p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteConfirmed" variant="danger" size="md">Ya, Hapus</x-button>
        </div>
    </x-modal>
</div>
