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

        <div class="flex flex-wrap items-center gap-2.5">
            <x-button type="button" wire:click="openCreateModal" variant="outline" size="md" icon="plus">
                Tambah Cepat / Impor PDF
            </x-button>
            <x-button :href="route('admin.jenis-surat.create')" :navigate="true" variant="primary" size="md" icon="file-pen-line">
                Editor Visual DomPDF
            </x-button>
        </div>
    </div>

    <x-card :flush="true">
        @if ($jenis->isEmpty())
            <x-empty-state icon="file-text" title="Belum ada jenis surat" description="Tambahkan jenis layanan surat dengan mengunggah contoh PDF atau melalui Editor Visual DomPDF." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">Nama Layanan Surat</th>
                            <th class="px-6 py-3.5">Template &amp; Kolom Form</th>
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
                                <td class="px-6 py-4 text-xs text-ink-soft">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($item->template_html)
                                            <x-badge tone="success">Visual DomPDF</x-badge>
                                        @else
                                            <x-badge tone="neutral">Narasi Standar</x-badge>
                                        @endif
                                        @if ($item->source_pdf_path)
                                            <x-badge tone="info">Impor PDF</x-badge>
                                        @endif
                                        <span class="tabular-nums">{{ count($item->effectiveFormFields()) }} kolom isian</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ count($item->persyaratan ?? []) }} syarat</td>
                                <td class="px-6 py-4">
                                    <button type="button" wire:click="toggleAktif({{ $item->id }})" class="cursor-pointer">
                                        <x-badge :tone="$item->aktif ? 'success' : 'neutral'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                    </button>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button type="button" wire:click="openPreviewModal({{ $item->id }})" variant="ghost" size="sm" icon="eye">Pratinjau PDF</x-button>
                                        <x-button :href="route('admin.jenis-surat.edit', $item)" :navigate="true" variant="secondary" size="sm" icon="file-pen-line">Edit DomPDF</x-button>
                                        <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" icon="sliders-horizontal">Info</x-button>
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
                    <div wire:key="surat-card-{{ $item->id }}" class="p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-ink">{{ $item->nama }}</span>
                            <button type="button" wire:click="toggleAktif({{ $item->id }})">
                                <x-badge :tone="$item->aktif ? 'success' : 'neutral'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </button>
                        </div>
                        <p class="text-xs text-ink-soft tabular-nums">
                            {{ count($item->persyaratan ?? []) }} syarat · {{ count($item->effectiveFormFields()) }} kolom isian
                        </p>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <x-button :href="route('admin.jenis-surat.edit', $item)" :navigate="true" variant="secondary" size="sm" class="flex-1">Edit DomPDF</x-button>
                            <x-button type="button" wire:click="openPreviewModal({{ $item->id }})" variant="outline" size="sm">PDF</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    {{-- Modal Tambah Cepat & Impor PDF --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Info Cepat Jenis Surat' : 'Tambah Jenis Surat / Impor PDF'" maxWidth="xl">
        <form wire:submit="save" class="space-y-4">
            <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.1] space-y-2">
                <label class="block text-xs font-semibold text-ink">Unggah Contoh Surat PDF (Opsional — Otomatis Jadi Template DomPDF)</label>
                <input
                    type="file"
                    wire:model="pdfTemplateFile"
                    accept="application/pdf,.pdf"
                    class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/80 file:text-primary hover:file:bg-primary-light"
                >
                <p class="text-[11px] text-ink-soft">Setelah disimpan, Anda dapat menyempurnakan tata letak dan kolom form secara visual di <strong>Editor Visual DomPDF</strong> tanpa menulis kode.</p>
                @error('pdfTemplateFile') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            </div>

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

            <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input type="checkbox" wire:model="aktif" class="rounded border-primary/30 text-primary focus:ring-primary/30">
                <span>Jenis surat aktif</span>
            </label>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" wire:loading.attr="disabled" variant="primary" size="md" icon="save">
                    <span wire:loading.remove wire:target="save,pdfTemplateFile">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Jenis Surat' }}</span>
                    <span wire:loading wire:target="save,pdfTemplateFile">Memproses...</span>
                </x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Pratinjau PDF Real Asli DomPDF --}}
    <x-modal :show="$showPreviewModal" :title="'Pratinjau PDF DomPDF — ' . $previewTitle" subtitle="Hasil render PDF asli dengan data simulasi warga" maxWidth="3xl">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] text-xs">
                <div>
                    <span class="text-ink-soft">Format Nomor:</span>
                    <span class="font-mono font-semibold text-primary ml-1">{{ $previewKode }}/0001/{{ strtoupper((string) pengaturan('kode_desa', 'DS-CONTOH')) }}/{{ now()->year }}</span>
                </div>
                <span class="text-ink-soft tabular-nums">{{ $previewFieldsCount }} kolom form pemohon</span>
            </div>

            @if ($previewId)
                <div class="rounded-2xl overflow-hidden ring-1 ring-primary/[0.1] bg-canvas">
                    <iframe
                        src="{{ route('admin.jenis-surat.preview-pdf', $previewId) }}"
                        title="Pratinjau PDF DomPDF {{ $previewTitle }}"
                        class="w-full h-[500px] bg-white"
                    ></iframe>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-primary/[0.06]">
                @if ($previewId)
                    <div class="flex items-center gap-2">
                        <x-button :href="route('admin.jenis-surat.preview-pdf', $previewId)" target="_blank" variant="ghost" size="sm" icon="external-link">Buka PDF di Tab Baru</x-button>
                        <x-button :href="route('admin.jenis-surat.edit', $previewId)" :navigate="true" variant="secondary" size="sm" icon="file-pen-line">Edit di Studio DomPDF</x-button>
                    </div>
                @endif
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
