<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <div class="relative flex-1 max-w-sm">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari judul berita atau pengumuman..."
                    class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            <select
                wire:model.live="tipeFilter"
                class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
                <option value="">Semua Tipe</option>
                <option value="berita">Berita</option>
                <option value="pengumuman">Pengumuman</option>
                <option value="agenda">Agenda</option>
            </select>
        </div>

        <x-button type="button" wire:click="openCreateModal" variant="primary" size="md" icon="plus">
            Buat Konten
        </x-button>
    </div>

    <x-card :flush="true">
        @if ($berita->isEmpty())
            <x-empty-state icon="newspaper" title="Belum ada berita atau pengumuman" description="Mulai publikasikan kabar dan agenda desa agar masyarakat selalu terinformasi." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">Judul</th>
                            <th class="px-6 py-3.5">Tipe</th>
                            <th class="px-6 py-3.5">Status Publikasi</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($berita as $item)
                            <tr wire:key="berita-row-{{ $item->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-ink">{{ $item->judul }}</div>
                                    <div class="text-xs font-mono text-ink-muted">{{ $item->slug }}</div>
                                </td>
                                <td class="px-6 py-4"><x-badge tone="primary">{{ ucfirst($item->tipe) }}</x-badge></td>
                                <td class="px-6 py-4">
                                    @if ($item->published_at)
                                        <x-badge tone="success">{{ $item->published_at->format('d M Y H:i') }}</x-badge>
                                    @else
                                        <x-badge tone="neutral">Draf</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($item->published_at)
                                            <x-button :href="route('publik.informasi.detail', $item->slug)" target="_blank" variant="ghost" size="sm" icon="external-link">Pratinjau</x-button>
                                        @endif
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
                @foreach ($berita as $item)
                    <div wire:key="berita-card-{{ $item->id }}" class="p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-sm text-ink">{{ $item->judul }}</span>
                            <x-badge tone="primary">{{ ucfirst($item->tipe) }}</x-badge>
                        </div>
                        <p class="text-xs text-ink-soft">{{ $item->published_at ? 'Terbit '.$item->published_at->format('d M Y') : 'Draf' }}</p>
                        <div class="flex items-center gap-2 pt-1">
                            <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" class="flex-1">Edit</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($berita->hasPages())
                <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $berita->links() }}</div>
            @endif
        @endif
    </x-card>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Konten Publik' : 'Buat Konten Publik'" maxWidth="2xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Judul Konten <span class="text-danger">*</span></label>
                <input type="text" wire:model="judul" placeholder="Judul berita, pengumuman, atau agenda" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                @error('judul') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Jenis Konten <span class="text-danger">*</span></label>
                    <select wire:model="tipe" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="berita">Berita</option>
                        <option value="pengumuman">Pengumuman</option>
                        <option value="agenda">Agenda</option>
                    </select>
                    @error('tipe') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Waktu Publikasi (Opsional)</label>
                    <input type="datetime-local" wire:model="published_at" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('published_at') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Ringkasan (Opsional)</label>
                <textarea wire:model="ringkasan" rows="2" placeholder="Ringkasan singkat..." class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
                @error('ringkasan') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Foto Sampul (Opsional, JPG/PNG/WEBP maks. 2 MB)</label>
                @if ($existingFoto && \Illuminate\Support\Facades\Storage::disk('public')->exists($existingFoto))
                    <div class="mb-2.5 flex items-center gap-3 p-2.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08]">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($existingFoto) }}" alt="Sampul saat ini" class="w-16 h-12 rounded-xl object-cover">
                        <span class="text-xs font-mono text-ink-soft truncate">{{ $existingFoto }}</span>
                    </div>
                @endif
                <input type="file" wire:model="foto" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary">
                @error('foto') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Isi Lengkap <span class="text-danger">*</span></label>
                <textarea wire:model="isi" rows="6" placeholder="Tulis isi informasi desa..." class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
                @error('isi') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" wire:loading.attr="disabled" variant="primary" size="md" icon="save">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Konten' }}</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Konten?" maxWidth="md">
        <p class="text-sm text-ink-soft">Hapus konten <strong class="text-ink">{{ $deleteTitle }}</strong>?</p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteConfirmed" wire:loading.attr="disabled" variant="danger" size="md">Ya, Hapus</x-button>
        </div>
    </x-modal>
</div>
