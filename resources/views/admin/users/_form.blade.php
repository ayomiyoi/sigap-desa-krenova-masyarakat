@php
    $isEdit = isset($user);
    $currentRole = old('role', $isEdit ? $user->roles->first()?->name : '');
    $currentRt = old('rt_id', $isEdit ? $user->rt_id : '');
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <x-input label="Nama Lengkap" name="name" :value="$user->name ?? null" placeholder="Nama lengkap pengguna" required />
    <x-input label="Alamat Email" name="email" type="email" :value="$user->email ?? null" placeholder="email@desa.id" required />
    <x-input label="Nomor HP / WhatsApp" name="no_hp" :value="$user->no_hp ?? null" placeholder="08xxxxxxxxxx" />

    <x-select label="Role Pengguna" name="role" required>
        <option value="">Pilih Role...</option>
        @foreach ($roles as $role)
            <option value="{{ $role->name }}" @selected($currentRole === $role->name)>
                {{ ucwords(str_replace('_', ' ', $role->name)) }}
            </option>
        @endforeach
    </x-select>

    <x-select label="Wilayah RT (Opsional)" name="rt_id" helper="Wajib diisi jika role adalah Ketua RT.">
        <option value="">Tidak Terikat RT</option>
        @foreach ($wilayahRt ?? [] as $rt)
            <option value="{{ $rt->id }}" @selected((string) $currentRt === (string) $rt->id)>
                {{ $rt->nama }}
            </option>
        @endforeach
    </x-select>

    <x-input
        label="{{ $isEdit ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi' }}"
        name="password"
        type="password"
        :required="! $isEdit"
        placeholder="{{ $isEdit ? 'Kosongkan jika tidak ingin mengubah' : 'Minimal 8 karakter' }}"
    />
</div>

@if ($isEdit)
    <div class="mt-5 pt-4 border-t border-primary/[0.06] space-y-4">
        <input type="hidden" name="is_active" value="0">
        <label class="inline-flex items-center gap-2.5 text-sm text-ink cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $user->is_active))
                class="rounded border-primary/30 text-primary focus:ring-primary/30"
            >
            <span>Akun aktif (dapat masuk ke sistem)</span>
        </label>

        @if (in_array($currentRole, ['kepala_desa', 'admin'], true))
            <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-3">
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">TANDA TANGAN DIGITAL (PNG/JPG)</p>
                @if ($user->ttd_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->ttd_path))
                    <div class="flex flex-wrap items-center gap-4">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->ttd_path) }}" alt="TTD {{ $user->name }}" class="h-14 bg-white rounded-xl p-1 ring-1 ring-primary/10 object-contain">
                        <label class="inline-flex items-center gap-2 text-xs text-danger font-medium cursor-pointer">
                            <input type="checkbox" name="hapus_ttd" value="1" class="rounded border-danger/30 text-danger">
                            <span>Hapus tanda tangan tersimpan</span>
                        </label>
                    </div>
                @endif
                <div>
                    <label for="ttd" class="block text-xs font-semibold text-ink mb-1.5">Unggah Spesimen TTD (Opsional, maks. 1 MB)</label>
                    <input id="ttd" type="file" name="ttd" accept="image/png,image/jpeg" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary">
                    <p class="mt-1 text-[11px] text-ink-soft">Gunakan PNG transparan agar tampil menyatu pada dokumen PDF.</p>
                    @error('ttd') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>
        @endif
    </div>
@endif
