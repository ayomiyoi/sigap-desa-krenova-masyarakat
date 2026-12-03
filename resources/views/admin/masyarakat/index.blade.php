@extends('layouts.admin')

@section('title', 'Data Masyarakat — Admin SIGAP')
@section('page-title', 'Data Masyarakat & Kependudukan')
@section('page-subtitle', 'Kelola penduduk, kartu keluarga, mutasi warga, impor/ekspor Excel, serta audit kualitas data')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Tampilkan log kesalahan baris impor jika ada --}}
        @if (session()->has('import_errors') && is_array(session('import_errors')))
            <x-card title="Detail Baris Impor yang Dilewati" subtitle="Baris di bawah ini gagal validasi sehingga tidak dimasukkan ke database">
                <ul class="space-y-1.5 text-xs text-danger max-h-44 overflow-y-auto pr-2 list-disc list-inside">
                    @foreach (session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        {{-- Ringkasan Kependudukan (1 Hero Card Hijau sesuai desain.md v2.0) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white shadow-green p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-white/15 ring-1 ring-white/20 flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5 text-white"></i>
                    </div>
                    <x-sparkline :values="[12, 18, 22, 26, 28, 30, max($totalWargaAktif, 1)]" tone="light" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">WARGA AKTIF</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums">{{ number_format($totalWargaAktif) }}</p>
                    <span class="text-xs text-secondary-light">Dari {{ number_format($totalWarga) }} tercatat</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center">
                        <i data-lucide="home" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[4, 6, 8, 9, 10, 12, max($totalKeluarga, 1)]" tone="secondary" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">KARTU KELUARGA</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalKeluarga) }}</p>
                    <span class="text-xs text-ink-soft">KK Terdaftar</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 flex flex-col justify-between">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">AUDIT KUALITAS DATA</p>
                    <h3 class="font-heading text-base font-bold tracking-tightest text-ink mt-1">Validasi Anomali Data</h3>
                    <p class="text-xs text-ink-soft mt-1">Deteksi NIK ganda, KK tanpa kepala keluarga, &amp; warga tanpa RT.</p>
                </div>
                <div class="mt-4">
                    <x-button :href="route('admin.masyarakat.validasi')" :navigate="true" variant="outline" size="sm" icon="shield-check">
                        Buka Validasi Data
                    </x-button>
                </div>
            </div>
        </div>

        {{-- Navigasi Tab --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap max-w-full p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a
                    href="{{ route('admin.masyarakat.index', ['tab' => 'warga']) }}"
                    wire:navigate
                    @if ($activeTab === 'warga') aria-current="page" @endif
                    class="px-4 py-2 rounded-full text-xs font-semibold transition-all {{ $activeTab === 'warga' ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' : 'text-ink-soft hover:text-primary' }}"
                >
                    Data Warga
                </a>
                <a
                    href="{{ route('admin.masyarakat.index', ['tab' => 'keluarga']) }}"
                    wire:navigate
                    @if ($activeTab === 'keluarga') aria-current="page" @endif
                    class="px-4 py-2 rounded-full text-xs font-semibold transition-all {{ $activeTab === 'keluarga' ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' : 'text-ink-soft hover:text-primary' }}"
                >
                    Kartu Keluarga
                </a>
                <a
                    href="{{ route('admin.masyarakat.index', ['tab' => 'statistik']) }}"
                    wire:navigate
                    @if ($activeTab === 'statistik') aria-current="page" @endif
                    class="px-4 py-2 rounded-full text-xs font-semibold transition-all {{ $activeTab === 'statistik' ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' : 'text-ink-soft hover:text-primary' }}"
                >
                    Statistik Kependudukan
                </a>
            </div>
        </div>

        @if ($activeTab === 'warga')
            @livewire('admin.warga-table')
        @elseif ($activeTab === 'keluarga')
            @livewire('admin.keluarga-table')
        @else
            {{-- Tab Statistik Kependudukan --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-5">
                    <x-card title="Distribusi Warga per RT" subtitle="Jumlah penduduk berstatus aktif pada setiap wilayah RT">
                        @php
                            $maxRtCount = max($rtList->max('warga_count') ?? 1, 1);
                        @endphp
                        @if ($rtList->isEmpty())
                            <x-empty-state icon="map-pin" title="Belum ada wilayah RT" description="Tambahkan wilayah RT terlebih dahulu untuk melihat sebaran." />
                        @else
                            <div class="space-y-3">
                                @foreach ($rtList as $rtItem)
                                    @php
                                        $pct = (int) round(($rtItem->warga_count / $maxRtCount) * 100);
                                    @endphp
                                    <div>
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="font-semibold text-ink">{{ $rtItem->nama }}</span>
                                            <span class="font-mono font-bold text-primary tabular-nums">{{ $rtItem->warga_count }}</span>
                                        </div>
                                        <div class="h-2.5 rounded-full bg-primary-softer overflow-hidden">
                                            <div class="h-full rounded-full bg-gradient-to-r from-primary to-primary-soft" style="width: {{ max($pct, 4) }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-card>
                </div>

                <div class="lg:col-span-3">
                    <x-card title="Komposisi Gender" subtitle="Warga berstatus aktif">
                        @php
                            $totalGender = max($genderStats['L'] + $genderStats['P'], 1);
                            $pctL = round(($genderStats['L'] / $totalGender) * 100);
                            $pctP = 100 - $pctL;
                            $circumference = 2 * 3.14159 * 36;
                            $dashL = ($pctL / 100) * $circumference;
                        @endphp
                        <div class="flex flex-col items-center py-2 space-y-4">
                            <svg class="w-32 h-32 -rotate-90" viewBox="0 0 96 96">
                                <circle cx="48" cy="48" r="36" fill="none" stroke="currentColor" stroke-width="12" class="text-secondary-light" />
                                <circle
                                    cx="48"
                                    cy="48"
                                    r="36"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="12"
                                    stroke-dasharray="{{ $dashL }} {{ $circumference }}"
                                    stroke-linecap="round"
                                    class="text-primary"
                                />
                            </svg>
                            <div class="w-full space-y-2 text-xs">
                                <div class="flex items-center justify-between p-2.5 rounded-xl bg-primary-softer/70">
                                    <span class="font-semibold text-ink">Laki-laki</span>
                                    <span class="font-mono font-bold text-primary tabular-nums">{{ $genderStats['L'] }} ({{ $pctL }}%)</span>
                                </div>
                                <div class="flex items-center justify-between p-2.5 rounded-xl bg-secondary-light/60">
                                    <span class="font-semibold text-ink">Perempuan</span>
                                    <span class="font-mono font-bold text-primary tabular-nums">{{ $genderStats['P'] }} ({{ $pctP }}%)</span>
                                </div>
                            </div>
                        </div>
                    </x-card>
                </div>

                <div class="lg:col-span-4">
                    <x-card title="Kelompok Usia" subtitle="Sebaran demografi usia aktif">
                        @php
                            $maxAge = max(max($ageGroups), 1);
                        @endphp
                        <div class="h-48 flex items-end justify-between gap-2.5 pt-6">
                            @foreach ($ageGroups as $label => $count)
                                @php
                                    $barPct = (int) round(($count / $maxAge) * 100);
                                @endphp
                                <div class="group relative flex-1 flex flex-col items-center gap-2 h-full justify-end">
                                    <span class="opacity-0 group-hover:opacity-100 transition-opacity -top-1 absolute px-2 py-0.5 rounded-full bg-primary-dark text-white text-[10.5px] font-bold tabular-nums shadow-soft">
                                        {{ $count }}
                                    </span>
                                    <div style="height: {{ max($barPct, 8) }}%" class="w-full max-w-[30px] rounded-t-xl bg-gradient-to-t from-primary to-secondary transition-all"></div>
                                    <span class="text-[11px] font-medium text-ink-soft tabular-nums">{{ $label }}</span>
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                </div>
            </div>
        @endif
    </div>
@endsection
