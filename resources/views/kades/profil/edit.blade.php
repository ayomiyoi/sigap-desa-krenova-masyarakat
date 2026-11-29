@extends('layouts.kades')

@section('title', 'Profil & TTD Kepala Desa — SIGAP')
@section('page-title', 'Profil &amp; Tanda Tangan Digital')
@section('page-subtitle', 'Kelola identitas akun Kepala Desa serta unggah spesimen tanda tangan resmi untuk penerbitan surat PDF')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;
        $hasTtd = filled($user->ttd_path) && Storage::disk('public')->exists($user->ttd_path);
    @endphp

    <div class="max-w-3xl space-y-5" data-gsap="fade-up">
        <form method="POST" action="{{ route('kades.profil.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="Data Akun Kepala Desa" subtitle="Informasi identitas dan kontak resmi Kepala Desa">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Nama Lengkap &amp; Gelar" name="name" :value="$user->name" required />
                    <x-input label="Alamat Email" name="email" type="email" :value="$user->email" required />
                    <x-input label="No. HP / WhatsApp" name="no_hp" :value="$user->no_hp" placeholder="08xxxxxxxxxx" />
                </div>
            </x-card>

            <x-card title="Spesimen Tanda Tangan Digital (TTD)" subtitle="Digunakan otomatis saat menerbitkan dokumen surat PDF resmi beserta QR Verifikasi">
                @if ($hasTtd)
                    <div class="mb-4 p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <img src="{{ Storage::disk('public')->url($user->ttd_path) }}" alt="TTD {{ $user->name }}" class="h-16 bg-white rounded-xl p-1.5 ring-1 ring-primary/10 object-contain">
                            <div>
                                <p class="text-xs font-semibold text-ink">Tanda tangan digital aktif</p>
                                <p class="text-[11px] font-mono text-ink-soft">{{ $user->ttd_path }}</p>
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-danger cursor-pointer">
                            <input type="checkbox" name="hapus_ttd" value="1" class="rounded border-danger/30 text-danger">
                            <span>Hapus tanda tangan</span>
                        </label>
                    </div>
                @else
                    <div class="mb-4 p-3.5 rounded-2xl bg-warning/10 ring-1 ring-warning/20 text-xs text-ink">
                        Belum ada tanda tangan terunggah. Unggah berkas PNG transparan agar dapat menerbitkan surat resmi.
                    </div>
                @endif

                <div>
                    <label for="ttd" class="block text-xs font-semibold text-ink mb-1.5">Unggah Gambar TTD (PNG/JPG, maks. 1 MB)</label>
                    <input id="ttd" type="file" name="ttd" accept="image/png,image/jpeg" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary hover:file:bg-primary-light">
                    @error('ttd') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </x-card>

            <x-card title="Ubah Kata Sandi (Opsional)" subtitle="Kosongkan apabila tidak ingin mengganti kata sandi saat ini">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Kata Sandi Baru" name="password" type="password" placeholder="Minimal 8 karakter" />
                    <x-input label="Konfirmasi Kata Sandi Baru" name="password_confirmation" type="password" placeholder="Ulangi kata sandi baru" />
                </div>

                <div class="flex justify-end pt-5 mt-5 border-t border-primary/[0.06]">
                    <x-button type="submit" variant="primary" size="md" icon="save">
                        Simpan Profil &amp; TTD
                    </x-button>
                </div>
            </x-card>
        </form>
    </div>
@endsection
