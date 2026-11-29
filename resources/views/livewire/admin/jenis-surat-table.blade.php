<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-sm">
            <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari jenis layanan surat..."
                class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
        </div>

        <x-button type="button" wire:click="openCreateModal" variant="primary" size="md" icon="plus">
            Tambah Jenis Surat
        </x-button>
    </div>

    <x-card :flush="true">
        @if ($jenis->isEmpty())
            <x-empty-state icon="file-text" title="Belum ada jenis surat" description="Tambahkan jenis layanan surat seperti Domisili, Usaha, atau Pengantar SKCK." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">Nama Layanan Surat</th>
                            <th class="px-6 py-3.5">Persyaratan</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($jenis as $item)
                            <tr wire:key="surat-row-{{ $item->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-ink">{{ $item->nama }}</span>
                                        @if ($item->kode_klasifikasi)
                                            <x-badge tone="primary">{{ $item->kode_klasifikasi }}</x-badge>
                                        @endif
                                    </div>
                                    <div class="text-xs font-mono text-ink-muted">{{ $item->slug }}</div>
                                </td>
                                <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ count($item->persyaratan ?? []) }} syarat</td>
                                <td class="px-6 py-4">
                                    <button type="button" wire:click="toggleAktif({{ $item->id }})" class="cursor-pointer">
                                        <x-badge :tone="$item->aktif ? 'success' : 'neutral'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                    </button>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button type="button" wire:click="openPreviewModal({{ $item->id }})" variant="ghost" size="sm" icon="eye">Template</x-button>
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
                @foreach ($jenis as $item)
                    <div wire:key="surat-card-{{ $item->id }}" class="p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-ink">{{ $item->nama }}</span>
                            <button type="button" wire:click="toggleAktif({{ $item->id }})">
                                <x-badge :tone="$item->aktif ? 'success' : 'neutral'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </button>
                        </div>
                        <p class="text-xs text-ink-soft tabular-nums">{{ count($item->persyaratan ?? []) }} syarat</p>
                        <div class="flex items-center gap-2 pt-1">
                            <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" class="flex-1">Edit</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Jenis Surat' : 'Tambah Jenis Surat'" maxWidth="xl">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-ink mb-1.5">Nama Jenis Surat <span class="text-danger">*</span></label>
                    <input type="text" wire:model="nama" placeholder="Contoh: Surat Keterangan Domisili" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('nama') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Kode Klasifikasi</label>
                    <input type="text" wire:model="kode_klasifikasi" placeholder="Contoh: 470" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('kode_klasifikasi') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Deskripsi</label>
                <textarea wire:model="deskripsi" rows="2" placeholder="Keterangan kegunaan surat..." class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
                @error('deskripsi') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-semibold text-ink">Daftar Persyaratan</label>
                    <button type="button" wire:click="addSyarat" class="group text-xs font-semibold text-primary hover:text-primary-dark inline-flex items-center gap-1">
                        <i data-lucide="plus" class="w-3.5 h-3.5 transition-transform group-hover:rotate-90"></i>
                        Tambah Syarat
                    </button>
                </div>
                <div class="space-y-2">
                    @foreach ($persyaratan as $idx => $syarat)
                        <div wire:key="syarat-{{ $idx }}" class="flex items-center gap-2">
                            <input
                                type="text"
                                wire:model="persyaratan.{{ $idx }}"
                                placeholder="Contoh: Fotokopi KTP"
                                class="flex-1 h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"
                            >
                            <button
                                type="button"
                                wire:click="removeSyarat({{ $idx }})"
                                class="h-10 px-3.5 rounded-full bg-white ring-1 ring-primary/[0.12] text-ink-soft hover:text-danger hover:bg-danger/10"
                            >
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Template Isi Surat (Opsional)</label>
                <textarea wire:model="template_isi" rows="4" placeholder="Contoh: Menerangkan bahwa &#123;&#123; $warga->nama &#125;&#125; mengajukan surat untuk &#123;&#123; $data_isian.keperluan &#125;&#125;." class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
                <p class="mt-1 text-[11px] text-ink-soft">Variabel didukung: <code>&#123;&#123; $warga->nama &#125;&#125;</code>, <code>&#123;&#123; $warga->nik &#125;&#125;</code>, <code>&#123;&#123; $data_isian.keperluan &#125;&#125;</code>.</p>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input type="checkbox" wire:model="aktif" class="rounded border-primary/30 text-primary focus:ring-primary/30">
                <span>Jenis surat aktif</span>
            </label>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" wire:loading.attr="disabled" variant="primary" size="md" icon="save">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Jenis Surat' }}</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-modal>

    <x-modal :show="$showPreviewModal" :title="'Pratinjau Template — ' . $previewTitle" subtitle="Tampilan teks dasar template (read-only)" maxWidth="lg">
        <div class="space-y-4">
            <div class="flex items-center justify-between px-4 py-2.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06]">
                <span class="text-xs text-ink-soft">Format Nomor Contoh</span>
                <span class="font-mono text-xs font-semibold text-primary">{{ $previewKode }}/0001/{{ strtoupper((string) pengaturan('kode_desa', 'DS-CONTOH')) }}/{{ now()->year }}</span>
            </div>
            <div class="p-4 rounded-2xl bg-white ring-1 ring-primary/[0.08] text-sm text-ink whitespace-pre-line leading-relaxed">{{ $previewBody }}</div>
            <div class="flex justify-end pt-3 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Tutup</x-button>
            </div>
        </div>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Jenis Surat?" maxWidth="md">
        <p class="text-sm text-ink-soft">Hapus layanan surat <strong class="text-ink">{{ $deleteName }}</strong>?</p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteConfirmed" wire:loading.attr="disabled" variant="danger" size="md">Ya, Hapus</x-button>
        </div>
    </x-modal>
</div>
