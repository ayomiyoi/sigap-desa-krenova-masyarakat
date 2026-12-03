<div class="space-y-5">
    {{-- Toolbar Pencarian, Filter & Tambah Modal --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <div class="relative flex-1 max-w-sm">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, email, atau no. HP..."
                    class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            <select
                wire:model.live="roleFilter"
                class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
                <option value="">Semua Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->name }}">{{ ucwords(str_replace('_', ' ', $r->name)) }}</option>
                @endforeach
            </select>

            <div wire:loading class="text-xs text-primary font-semibold inline-flex items-center gap-1.5">
                <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                <span>Memproses...</span>
            </div>
        </div>

        <x-button type="button" wire:click="openCreateModal" variant="primary" size="md" icon="plus">
            Tambah Pengguna
        </x-button>
    </div>

    <x-card :flush="true">
        @if ($users->isEmpty())
            <x-empty-state
                icon="users"
                title="Pengguna tidak ditemukan"
                description="Ubah kata kunci pencarian atau tambahkan pengguna baru melalui tombol di atas."
            />
        @else
            {{-- Tabel Desktop --}}
            <div class="table-scroll hidden xl:block overflow-x-auto" tabindex="0" role="region" aria-label="Tabel pengguna, geser horizontal untuk melihat kolom lainnya">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">Pengguna</th>
                            <th class="px-6 py-3.5">Role</th>
                            <th class="px-6 py-3.5">Wilayah RT</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($users as $user)
                            <tr wire:key="user-row-{{ $user->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-ink">{{ $user->name }}</div>
                                    <div class="text-xs text-ink-soft">{{ $user->email }}</div>
                                    @if ($user->no_hp)
                                        <div class="text-xs text-ink-muted tabular-nums">{{ $user->no_hp }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @forelse ($user->roles as $userRole)
                                        <x-badge tone="primary">{{ ucwords(str_replace('_', ' ', $userRole->name)) }}</x-badge>
                                    @empty
                                        <x-badge tone="neutral">Tanpa Role</x-badge>
                                    @endforelse
                                </td>
                                <td class="px-6 py-4 text-ink-soft">{{ $user->wilayah?->nama ?? '-' }}</td>
                                <td class="px-6 py-4">
                                    <x-badge :tone="$user->is_active ? 'success' : 'danger'">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-button type="button" wire:click="openEditModal({{ $user->id }})" variant="outline" size="sm" icon="pencil">
                                            Edit
                                        </x-button>

                                        @if ($user->id !== auth()->id())
                                            <x-button
                                                type="button"
                                                wire:click="confirmToggleStatus({{ $user->id }})"
                                                :variant="$user->is_active ? 'ghost' : 'secondary'"
                                                size="sm"
                                            >
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Daftar Card Mobile --}}
            <div class="xl:hidden divide-y divide-primary/[0.06]">
                @foreach ($users as $user)
                    <div wire:key="user-card-{{ $user->id }}" class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-sm text-ink">{{ $user->name }}</p>
                                <p class="text-xs text-ink-soft">{{ $user->email }}</p>
                            </div>
                            <x-badge :tone="$user->is_active ? 'success' : 'danger'">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                            @foreach ($user->roles as $userRole)
                                <x-badge tone="primary">{{ ucwords(str_replace('_', ' ', $userRole->name)) }}</x-badge>
                            @endforeach
                            <span>RT: {{ $user->wilayah?->nama ?? '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <x-button type="button" wire:click="openEditModal({{ $user->id }})" variant="outline" size="sm" class="flex-1">Edit</x-button>
                            @if ($user->id !== auth()->id())
                                <x-button type="button" wire:click="confirmToggleStatus({{ $user->id }})" variant="ghost" size="sm">
                                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($users->hasPages())
                <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $users->links() }}</div>
            @endif
        @endif
    </x-card>

    {{-- Modal Tambah / Edit Pengguna --}}
    <x-modal
        :show="$showFormModal"
        :title="$editingId ? 'Edit Pengguna' : 'Tambah Pengguna Baru'"
        subtitle="Isi biodata akun, peran akses, serta wilayah RT bila diperlukan."
        maxWidth="xl"
    >
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" wire:model="name" placeholder="Nama lengkap" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Alamat Email <span class="text-danger">*</span></label>
                    <input type="email" wire:model="email" placeholder="email@desa.id" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('email') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">No. HP / WhatsApp</label>
                    <input type="text" wire:model="no_hp" placeholder="08xxxxxxxxxx" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('no_hp') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Role <span class="text-danger">*</span></label>
                    <select wire:model.live="role" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="">Pilih Role...</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r->name }}">{{ ucwords(str_replace('_', ' ', $r->name)) }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Wilayah RT (Opsional)</label>
                    <select wire:model="rt_id" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="">Tidak Terikat RT</option>
                        @foreach ($wilayahRt as $rt)
                            <option value="{{ $rt->id }}">{{ $rt->nama }}</option>
                        @endforeach
                    </select>
                    @error('rt_id') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">
                        {{ $editingId ? 'Password Baru (Opsional)' : 'Password' }}
                        @if (! $editingId) <span class="text-danger">*</span> @endif
                    </label>
                    <input type="password" wire:model="password" placeholder="{{ $editingId ? 'Kosongkan jika tetap' : 'Minimal 8 karakter' }}" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                    @error('password') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($editingId && $editingId !== auth()->id())
                <label class="inline-flex items-center gap-2 text-sm text-ink pt-1 cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="rounded border-primary/30 text-primary focus:ring-primary/30">
                    <span>Akun aktif</span>
                </label>
            @endif

            @if (in_array($role, ['kepala_desa', 'admin'], true))
                <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">PENGESAHAN DOKUMEN</p>
                            <p class="text-xs font-semibold text-ink">Tanda Tangan Digital (PNG/JPG maks. 1 MB)</p>
                        </div>
                        @if ($existingTtdPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($existingTtdPath))
                            <button type="button" wire:click="removeTtd" class="text-xs font-semibold text-danger hover:underline">
                                Hapus TTD
                            </button>
                        @endif
                    </div>

                    @if ($existingTtdPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($existingTtdPath))
                        <div class="p-2.5 rounded-2xl bg-white ring-1 ring-primary/[0.08] inline-flex items-center gap-3">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($existingTtdPath) }}" alt="TTD aktif" class="h-14 max-w-[180px] object-contain">
                            <span class="text-[11px] font-mono text-ink-soft">TTD aktif</span>
                        </div>
                    @endif

                    <div>
                        <input
                            type="file"
                            wire:model="ttdFile"
                            accept="image/png,image/jpeg"
                            class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary hover:file:bg-primary-light"
                        >
                        <p class="mt-1 text-[11px] text-ink-soft">Disarankan PNG berlatar belakang transparan agar menyatu rapi di dokumen PDF.</p>
                        @error('ttdFile') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" wire:loading.attr="disabled" variant="primary" size="md" icon="save">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Pengguna' }}</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Status Akun --}}
    <x-modal
        :show="$showConfirmModal"
        :title="$targetIsActive ? 'Nonaktifkan Akun Pengguna?' : 'Aktifkan Kembali Akun?'"
        maxWidth="md"
    >
        <p class="text-sm text-ink-soft leading-relaxed">
            @if ($targetIsActive)
                Pengguna <strong class="text-ink">{{ $targetName }}</strong> tidak akan bisa masuk ke sistem setelah dinonaktifkan.
            @else
                Pengguna <strong class="text-ink">{{ $targetName }}</strong> akan dapat masuk kembali ke sistem SIGAP.
            @endif
        </p>

        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button
                type="button"
                wire:click="toggleActiveConfirmed"
                wire:loading.attr="disabled"
                :variant="$targetIsActive ? 'danger' : 'primary'"
                size="md"
            >
                {{ $targetIsActive ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}
            </x-button>
        </div>
    </x-modal>
</div>
