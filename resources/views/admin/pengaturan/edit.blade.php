@extends('layouts.admin')

@section('title', 'Pengaturan Desa — Admin SIGAP')
@section('page-title', 'Pengaturan Desa')
@section('page-subtitle', 'Identitas resmi pemerintah desa untuk portal publik, peta default, dan kop surat digital')

@section('content')
    @php
        $logoPath = $pengaturan['logo'] ?? null;
        $kopPath = $pengaturan['kop_surat'] ?? null;
        $hasLogo = $logoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath);
        $hasKop = $kopPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($kopPath);
    @endphp

    <div class="max-w-4xl space-y-5" data-gsap="fade-up">
        <form method="POST" action="{{ route('admin.pengaturan.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="Identitas & Kontak Pemerintah Desa" subtitle="Disimpan persisten ke database dan digunakan pada header portal publik serta kop surat PDF.">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-input label="Nama Desa" name="nama_desa" :value="$pengaturan['nama_desa'] ?? ''" required />
                    <x-input label="Kode Desa (Penomoran Surat)" name="kode_desa" :value="$pengaturan['kode_desa'] ?? ''" placeholder="Contoh: DS-CONTOH" />
                    <x-input label="Kecamatan" name="kecamatan" :value="$pengaturan['kecamatan'] ?? ''" />
                    <x-input label="Kabupaten / Kota" name="kabupaten" :value="$pengaturan['kabupaten'] ?? ''" />
                    <x-input label="Provinsi" name="provinsi" :value="$pengaturan['provinsi'] ?? ''" />
                    <x-input label="Kode Pos" name="kode_pos" :value="$pengaturan['kode_pos'] ?? ''" />
                    <x-input label="Email Resmi Desa" name="email_desa" type="email" :value="$pengaturan['email_desa'] ?? ''" />
                    <x-input label="Telepon Kantor Desa" name="telepon_desa" :value="$pengaturan['telepon_desa'] ?? ''" />
                </div>

                <div class="mt-5">
                    <x-textarea label="Alamat Lengkap Kantor Desa" name="alamat_kantor" rows="2" :value="$pengaturan['alamat_kantor'] ?? ''" />
                </div>
            </x-card>

            <x-card title="Koordinat Default Peta GIS" subtitle="Titik pusat awal peta interaktif Leaflet pada portal desa dan panel wilayah.">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <x-input label="Latitude" name="koordinat_lat" type="number" step="any" :value="$pengaturan['koordinat_lat'] ?? '-7.150975'" placeholder="-7.150975" />
                    <x-input label="Longitude" name="koordinat_lng" type="number" step="any" :value="$pengaturan['koordinat_lng'] ?? '110.140259'" placeholder="110.140259" />
                    <x-input label="Zoom Default (1–20)" name="zoom_default" type="number" min="1" max="20" :value="$pengaturan['zoom_default'] ?? '14'" placeholder="14" />
                </div>
            </x-card>

            <x-card title="Logo & Kop Surat Resmi" subtitle="Unggah berkas JPG, PNG, atau WEBP maksimal 2 MB.">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-3">
                        <label for="logo" class="block text-xs font-semibold text-ink">Logo Desa (Sidebar & Kop Surat)</label>
                        @if ($hasLogo)
                            <div class="p-3 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] flex items-center gap-3">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logoPath) }}" alt="Logo Desa" class="w-12 h-12 rounded-[14px] object-contain bg-white p-1 ring-1 ring-primary/10">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink truncate">Logo aktif tersimpan</p>
                                    <p class="text-[11px] font-mono text-ink-soft truncate">{{ $logoPath }}</p>
                                </div>
                            </div>
                        @else
                            <div class="p-3 rounded-2xl bg-primary-softer/50 ring-1 ring-primary/[0.06] text-xs text-ink-soft">
                                Belum ada logo terunggah — sidebar otomatis menggunakan ikon monogram <strong>S</strong>.
                            </div>
                        @endif
                        <input id="logo" type="file" name="logo" accept="image/*" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary hover:file:bg-primary-light">
                        @error('logo')
                            <p class="text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-3">
                        <label for="kop_surat" class="block text-xs font-semibold text-ink">Banner Kop Surat Resmi (Opsional)</label>
                        @if ($hasKop)
                            <div class="p-3 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-2">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($kopPath) }}" alt="Kop Surat Resmi" class="w-full max-h-20 object-contain rounded-[12px] bg-white p-1 ring-1 ring-primary/10">
                                <p class="text-[11px] font-mono text-ink-soft truncate">{{ $kopPath }}</p>
                            </div>
                        @else
                            <div class="p-3 rounded-2xl bg-primary-softer/50 ring-1 ring-primary/[0.06] text-xs text-ink-soft">
                                Belum ada gambar kop surat — template PDF akan menyusun kop otomatis dari teks identitas &amp; logo desa.
                            </div>
                        @endif
                        <input id="kop_surat" type="file" name="kop_surat" accept="image/*" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary hover:file:bg-primary-light">
                        @error('kop_surat')
                            <p class="text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex justify-end pt-5 mt-5 border-t border-primary/[0.06]">
                    <x-button type="submit" variant="primary" size="md" icon="save">
                        Simpan Perubahan
                    </x-button>
                </div>
            </x-card>
        </form>
    </div>
@endsection
