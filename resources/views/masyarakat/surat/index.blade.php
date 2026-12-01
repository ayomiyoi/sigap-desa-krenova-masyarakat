@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Layanan Surat — SIGAP')
@section('page-title', 'Layanan Surat')
@section('page-subtitle', 'Pilih jenis surat, cek persyaratan, dan ajukan secara online')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            @include('masyarakat.surat._subnav')
        </div>

        @if (! $profilStatus['lengkap'])
            <div class="p-4 rounded-2xl bg-warning/10 ring-1 ring-warning/25 text-xs text-ink flex items-start gap-3">
                <i data-lucide="alert-circle" class="w-4 h-4 text-warning shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-semibold text-warning">Data Profil Belum Lengkap</p>
                    <p class="text-ink-soft mt-0.5">
                        Kolom berikut belum tercatat di data kependudukan Anda: <strong>{{ implode(', ', $profilStatus['missing']) }}</strong>.
                        Pastikan Anda melengkapinya saat mengisi formulir pengajuan surat.
                    </p>
                </div>
            </div>
        @endif

        <x-card title="Katalog Jenis Surat" subtitle="Cari layanan surat administrasi desa yang Anda butuhkan">
            <form method="GET" action="{{ route('masyarakat.surat.index') }}" class="flex flex-wrap items-end gap-3 mb-6">
                <div class="min-w-[240px] flex-1">
                    <x-input label="Cari Jenis Surat" name="q" :value="request('q')" placeholder="Contoh: Domisili, Usaha, SKCK..." />
                </div>
                <x-button type="submit" variant="primary" size="md" icon="search">Cari</x-button>
                @if (request()->filled('q'))
                    <x-button :href="route('masyarakat.surat.index')" :navigate="true" variant="ghost" size="md" icon="rotate-ccw">Reset</x-button>
                @endif
            </form>

            @if ($jenisList->isEmpty())
                <x-empty-state
                    icon="file-text"
                    title="Jenis Surat Tidak Ditemukan"
                    description="Belum ada jenis surat aktif atau tidak cocok dengan kata kunci pencarian."
                />
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach ($jenisList as $item)
                        @php
                            $syaratCount = count(is_array($item->persyaratan) ? $item->persyaratan : []);
                            $estimasiHari = data_get($item->template_settings, 'estimasi_hari', 2);
                        @endphp
                        <div class="rounded-2xl bg-primary-softer/50 ring-1 ring-primary/[0.08] p-5 flex flex-col justify-between gap-4 hover:bg-white hover:shadow-soft transition-all">
                            <div class="space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="w-10 h-10 rounded-[12px] bg-primary-light text-primary flex items-center justify-center shrink-0">
                                        <i data-lucide="file-text" class="w-5 h-5"></i>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        @if ($item->kode_klasifikasi)
                                            <x-badge tone="primary">Kode {{ $item->kode_klasifikasi }}</x-badge>
                                        @endif
                                    </div>
                                </div>

                                <h3 class="font-heading text-base font-bold text-ink">{{ $item->nama }}</h3>
                                <p class="text-xs text-ink-soft leading-relaxed line-clamp-2 min-h-[34px]">
                                    {{ $item->deskripsi ?: 'Pengajuan layanan surat administrasi resmi desa.' }}
                                </p>

                                <div class="flex flex-wrap items-center gap-3 pt-1 text-[11px] text-ink-soft tabular-nums">
                                    <span class="inline-flex items-center gap-1">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 text-primary"></i>
                                        Estimasi {{ $estimasiHari }} hari kerja
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <i data-lucide="check-square" class="w-3.5 h-3.5 text-primary"></i>
                                        {{ $syaratCount }} persyaratan
                                    </span>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-primary/[0.06] flex flex-wrap items-center justify-between gap-2">
                                <x-button :href="route('masyarakat.surat.persyaratan', $item)" :navigate="true" variant="outline" size="sm" icon="list-checks">
                                    Cek Syarat
                                </x-button>
                                <x-button :href="route('masyarakat.surat.create', $item)" :navigate="true" variant="primary" size="sm" iconEnd="arrow-right">
                                    Ajukan
                                </x-button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
@endsection
