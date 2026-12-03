<div class="space-y-5">
    {{-- Toolbar Pencarian, Filter, Import & Export --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 flex-1">
            <div class="relative flex-1 min-w-[220px] max-w-sm">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, NIK penuh, atau No. KK..."
                    class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            <select wire:model.live="rtFilter" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua RT</option>
                @foreach ($rtList as $rt)
                    <option value="{{ $rt->id }}">{{ $rt->nama }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="wafat">Wafat</option>
                <option value="pindah">Pindah Keluar</option>
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-button type="button" @click="$dispatch('open-modal', 'import-warga-modal')" variant="outline" size="md" icon="upload">
                Import Excel
            </x-button>

            <x-button
                :href="route('admin.masyarakat.warga.export', ['rt_id' => $rtFilter, 'status' => $statusFilter])"
                variant="secondary"
                size="md"
                icon="download"
            >
                Export Excel
            </x-button>

            <x-button type="button" wire:click="openCreateModal" variant="primary" size="md" icon="plus">
                Tambah Warga
            </x-button>
        </div>
    </div>

    <x-card :flush="true">
        @if ($warga->isEmpty())
            <x-empty-state icon="users" title="Data warga belum tersedia" description="Tambahkan data penduduk atau impor secara massal melalui file Excel." />
        @else
            <div class="table-scroll hidden xl:block overflow-x-auto" tabindex="0" role="region" aria-label="Tabel data warga, geser horizontal untuk melihat kolom lainnya">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">NIK (Tersensor)</th>
                            <th class="px-6 py-3.5">Nama Lengkap</th>
                            <th class="px-6 py-3.5">L/P &amp; RT</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($warga as $item)
                            <tr wire:key="warga-row-{{ $item->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4 font-mono text-xs text-ink-soft tabular-nums">{{ $item->masked_nik }}</td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-ink">{{ $item->nama_lengkap }}</div>
                                    <div class="text-xs text-ink-soft">{{ ucwords(str_replace('_', ' ', $item->status_keluarga)) }}</div>
                                </td>
                                <td class="px-6 py-4 text-ink-soft">
                                    {{ $item->jenis_kelamin }} · {{ $item->rt?->nama ?? 'Belum ada RT' }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $stTone = match ($item->status_kependudukan) {
                                            'wafat' => 'danger',
                                            'pindah' => 'warning',
                                            default => 'success',
                                        };
                                    @endphp
                                    <x-badge :tone="$stTone">{{ ucfirst($item->status_kependudukan) }}</x-badge>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <x-button type="button" wire:click="openDetailModal({{ $item->id }})" variant="ghost" size="sm" icon="eye">Detail</x-button>
                                        <x-button type="button" wire:click="openMutasiModal({{ $item->id }})" variant="ghost" size="sm" icon="repeat">Mutasi</x-button>
                                        <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" icon="pencil">Edit</x-button>
                                        <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Hapus</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="xl:hidden divide-y divide-primary/[0.06]">
                @foreach ($warga as $item)
                    <div wire:key="warga-card-{{ $item->id }}" class="p-4 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-sm text-ink">{{ $item->nama_lengkap }}</p>
                                <p class="font-mono text-xs text-ink-soft">{{ $item->masked_nik }}</p>
                            </div>
                            <x-badge tone="primary">{{ $item->rt?->nama ?? '-' }}</x-badge>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <x-button type="button" wire:click="openDetailModal({{ $item->id }})" variant="ghost" size="sm">Detail</x-button>
                            <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" class="flex-1">Edit</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($warga->hasPages())
                <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $warga->links() }}</div>
            @endif
        @endif
    </x-card>

    {{-- Modal Tambah / Edit Warga --}}
    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Data Warga' : 'Tambah Warga Baru'" maxWidth="2xl">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">NIK (16 Digit) <span class="text-danger">*</span></label>
                    <input type="text" wire:model="nik" maxlength="16" placeholder="3301xxxxxxxxxxxx" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] font-mono text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('nik') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" wire:model="nama_lengkap" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('nama_lengkap') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Jenis Kelamin <span class="text-danger">*</span></label>
                    <select wire:model="jenis_kelamin" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Tanggal Lahir <span class="text-danger">*</span></label>
                    <input type="date" wire:model="tanggal_lahir" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('tanggal_lahir') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Tempat Lahir</label>
                    <input type="text" wire:model="tempat_lahir" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Agama</label>
                    <input type="text" wire:model="agama" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Pekerjaan</label>
                    <input type="text" wire:model="pekerjaan" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Status Hubungan Keluarga</label>
                    <select wire:model="status_keluarga" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="kepala_keluarga">Kepala Keluarga</option>
                        <option value="istri">Istri</option>
                        <option value="anak">Anak</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>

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
                    <label class="block text-xs font-semibold text-ink mb-1.5">Kartu Keluarga</label>
                    <select wire:model="keluarga_id" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="">Tanpa KK / Atur Nanti</option>
                        @foreach ($keluargaList as $kk)
                            <option value="{{ $kk->id }}">{{ $kk->masked_no_kk }} · {{ $kk->rt?->nama ?? '-' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">No. HP</label>
                    <input type="text" wire:model="no_hp" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Status Kependudukan</label>
                    <select wire:model="status_kependudukan" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="aktif">Aktif</option>
                        <option value="wafat">Wafat</option>
                        <option value="pindah">Pindah Keluar</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Alamat Lengkap</label>
                <textarea wire:model="alamat" rows="2" class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Warga' }}</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Detail Warga (NIK Lengkap hanya untuk Admin / Kades) --}}
    <x-modal :show="$showDetailModal && $detailWarga" title="Detail Data Penduduk" subtitle="Akses NIK lengkap tercatat pada log keamanan sistem" maxWidth="xl">
        @if ($detailWarga)
            <div class="space-y-4 text-sm">
                <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-2">
                    <div class="flex justify-between gap-4">
                        <span class="text-ink-soft">NIK</span>
                        <span class="font-mono font-bold text-ink tabular-nums">
                            {{ $canViewFullNik ? $detailWarga->nik : $detailWarga->masked_nik }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-ink-soft">Nama Lengkap</span>
                        <span class="font-semibold text-ink">{{ $detailWarga->nama_lengkap }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-ink-soft">Tempat / Tgl Lahir</span>
                        <span class="text-ink">{{ $detailWarga->tempat_lahir ?? '-' }}, {{ $detailWarga->tanggal_lahir?->format('d M Y') }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-ink-soft">Wilayah RT / Status</span>
                        <span class="text-ink">{{ $detailWarga->rt?->nama ?? '-' }} · {{ ucfirst($detailWarga->status_kependudukan) }}</span>
                    </div>
                </div>

                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-2">RIWAYAT MUTASI</p>
                    @if ($detailWarga->mutasi->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada catatan mutasi kependudukan.</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($detailWarga->mutasi as $mut)
                                <div class="p-3 rounded-xl bg-white ring-1 ring-primary/[0.06] flex justify-between gap-3 text-xs">
                                    <div>
                                        <span class="font-semibold text-ink">{{ ucwords(str_replace('_', ' ', $mut->tipe)) }}</span>
                                        @if ($mut->keterangan)
                                            <p class="text-ink-soft">{{ $mut->keterangan }}</p>
                                        @endif
                                    </div>
                                    <span class="font-mono text-ink-soft">{{ $mut->tanggal?->format('d/m/Y') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex justify-end pt-3 border-t border-primary/[0.06]">
                    <x-button type="button" wire:click="closeModals" variant="outline" size="md">Tutup</x-button>
                </div>
            </div>
        @endif
    </x-modal>

    {{-- Modal Catat Mutasi --}}
    <x-modal :show="$showMutasiModal" :title="'Catat Mutasi — ' . $mutasiWargaNama" maxWidth="md">
        <form wire:submit="saveMutasi" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Jenis Mutasi <span class="text-danger">*</span></label>
                <select wire:model="mutasiTipe" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <option value="lahir">Kelahiran</option>
                    <option value="wafat">Wafat / Kematian</option>
                    <option value="pindah_masuk">Pindah Masuk</option>
                    <option value="pindah_keluar">Pindah Keluar</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Tanggal Peristiwa <span class="text-danger">*</span></label>
                <input type="date" wire:model="mutasiTanggal" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                @error('mutasiTanggal') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Keterangan</label>
                <textarea wire:model="mutasiKeterangan" rows="2" class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-3 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">Simpan Mutasi</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Hapus Warga --}}
    <x-modal :show="$showDeleteModal" title="Hapus Data Warga?" maxWidth="md">
        <p class="text-sm text-ink-soft">Apakah Anda yakin ingin menghapus data warga <strong class="text-ink">{{ $deleteName }}</strong>?</p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteConfirmed" variant="danger" size="md">Ya, Hapus</x-button>
        </div>
    </x-modal>

    {{-- Modal Import Excel Warga --}}
    <x-modal name="import-warga-modal" title="Import Data Warga (Excel)" subtitle="Unggah file .xlsx, .xls, atau .csv dengan header standar" maxWidth="lg">
        <form method="POST" action="{{ route('admin.masyarakat.warga.import') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] text-xs space-y-2">
                <p class="font-semibold text-ink">Header Wajib:</p>
                <p class="font-mono text-primary">nik, nama_lengkap, jenis_kelamin, tanggal_lahir, rt, nama_keluarga</p>
                <a href="{{ asset('template/warga-import.xlsx') }}" class="inline-flex items-center gap-1.5 font-semibold text-primary hover:underline">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    Unduh Template Excel (.xlsx)
                </a>
            </div>
            <div>
                <label for="file_excel_warga" class="block text-xs font-semibold text-ink mb-1.5">Pilih File Excel <span class="text-danger">*</span></label>
                <input id="file_excel_warga" type="file" name="file" accept=".xlsx,.xls,.csv" required class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary">
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" @click="$dispatch('close-modal', 'import-warga-modal')" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="upload">Mulai Import</x-button>
            </div>
        </form>
    </x-modal>
</div>
