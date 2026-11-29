@extends('layouts.admin')

@section('title', 'Dashboard Admin — SIGAP')
@section('page-title', 'Dashboard Admin')
@section('page-subtitle', 'Ringkasan sistem informasi geografis, kependudukan, dan pelayanan desa')

@section('content')
    {{-- Hero Banner Ringkas (rounded-[22px]) --}}
    <div class="mb-6 rounded-[22px] bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft p-6 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-5" data-gsap="fade-up">
        <div>
            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-1.5">PUSAT KENDALI SIGAP</p>
            <h2 class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest text-ink leading-tight">
                Selamat datang,
                <span class="bg-gradient-to-r from-primary-mid via-primary to-primary-dark bg-clip-text text-transparent">
                    {{ auth()->user()->name }}
                </span>
            </h2>
            <p class="text-sm text-ink-soft mt-1.5 max-w-2xl">
                Pantau statistik master wilayah, akun perangkat desa, aspirasi warga, dan kesiapan layanan surat digital dalam satu tampilan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-button :href="route('admin.users.index')" :navigate="true" variant="primary" size="md" icon="plus">
                Kelola Pengguna
            </x-button>
            <x-button :href="route('admin.wilayah.index')" :navigate="true" variant="outline" size="md" icon="map-pin">
                Data Wilayah
            </x-button>
        </div>
    </div>

    {{-- Section Stat Cards (Hanya 1 Hero Card Full Hijau sesuai design.md v2.0) --}}
    <div class="mb-2">
        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55 mb-3">UTAMA</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {{-- Card 1: Full Green Hero Metric --}}
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white shadow-green p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift" data-gsap="fade-up">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-white/15 ring-1 ring-white/20 flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5 text-white"></i>
                    </div>
                    <x-sparkline :values="[4, 7, 6, 11, 10, 15, max($totalUser, 1)]" tone="light" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">TOTAL PENGGUNA</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums">{{ number_format($totalUser) }}</p>
                    <span class="text-xs font-medium text-secondary-light">Akun Terdaftar</span>
                </div>
            </div>

            {{-- Card 2: Secondary Lime Icon Container --}}
            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift" data-gsap="fade-up">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center">
                        <i data-lucide="house" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[8, 12, 11, 16, 18, 22, max($totalWarga, 2)]" tone="secondary" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">DATA WARGA</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalWarga) }}</p>
                    <span class="text-xs text-ink-soft">Penduduk</span>
                </div>
            </div>

            {{-- Card 3: Laporan --}}
            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift" data-gsap="fade-up">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-primary-light/80 text-primary flex items-center justify-center">
                        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[5, 9, 8, 12, 14, 13, max($totalLaporan, 3)]" tone="primary" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">LAPORAN GIS</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalLaporan) }}</p>
                    <span class="text-xs text-ink-soft">Aspirasi</span>
                </div>
            </div>

            {{-- Card 4: Surat Digital --}}
            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift" data-gsap="fade-up">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-info/10 text-info flex items-center justify-center">
                        <i data-lucide="file-text" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[3, 6, 7, 9, 12, 15, max($totalSurat, 2)]" tone="info" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">SURAT DIGITAL</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalSurat) }}</p>
                    <span class="text-xs text-ink-soft">Dokumen</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Section Tren Aktivitas + Pintasan Modul (gap 20px / mt-5) --}}
    <div class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Chart Bar dengan Gradient Vertikal & Tooltip Pill bg-primary-dark --}}
        <div class="lg:col-span-5" data-gsap="fade-up">
            <x-card title="Tren Layanan Mingguan" subtitle="Ringkasan aktivitas aspirasi & persuratan 7 hari terakhir">
                <x-slot:actions>
                    <x-badge tone="primary">TREN</x-badge>
                </x-slot:actions>

                @foreach ($tren as $bar)
                    {{-- Placeholder keep clean alignment --}}
                @endforeach
                <div class="h-44 flex items-end justify-between gap-3 pt-6 px-1">
                    @foreach ($tren as $bar)
                        <div class="group relative flex-1 flex flex-col items-center gap-2 h-full justify-end">
                            <span class="opacity-0 group-hover:opacity-100 transition-opacity -top-1 absolute px-2 py-0.5 rounded-full bg-primary-dark text-white text-[10.5px] font-bold tabular-nums shadow-soft pointer-events-none whitespace-nowrap">
                                {{ $bar['val'] }} (L:{{ $bar['laporan'] }}/S:{{ $bar['surat'] }})
                            </span>
                            <div
                                style="height: {{ $bar['pct'] }}%"
                                class="w-full max-w-[32px] rounded-t-xl bg-gradient-to-t from-primary to-primary-soft/80 group-hover:from-primary-mid group-hover:to-secondary transition-all duration-200"
                            ></div>
                            <span class="text-[11px] font-medium text-ink-soft">{{ $bar['day'] }}</span>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        {{-- Pintasan Modul Administrasi --}}
        <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-5">
            <x-card :interactive="true" data-gsap="fade-up">
                <div class="w-11 h-11 rounded-[14px] bg-primary-light/80 text-primary flex items-center justify-center mb-4">
                    <i data-lucide="map-pin" class="w-5 h-5"></i>
                </div>
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">SPASIAL</p>
                <h3 class="font-heading text-base font-bold tracking-tightest text-ink mt-1">Wilayah & GeoJSON</h3>
                <p class="text-sm text-ink-soft mt-1.5 mb-4">Kelola Desa, Dusun, RW, RT serta poligon GeoJSON untuk peta interaktif.</p>
                <x-button :href="route('admin.wilayah.index')" :navigate="true" variant="secondary" size="sm" iconEnd="arrow-right">
                    Buka Wilayah
                </x-button>
            </x-card>

            <x-card :interactive="true" data-gsap="fade-up">
                <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center mb-4">
                    <i data-lucide="layers" class="w-5 h-5"></i>
                </div>
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">MASTER</p>
                <h3 class="font-heading text-base font-bold tracking-tightest text-ink mt-1">Kategori & Jenis Surat</h3>
                <p class="text-sm text-ink-soft mt-1.5 mb-4">Atur kategori pengaduan, persyaratan surat digital, serta konten berita.</p>
                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('admin.kategori-laporan.index')" :navigate="true" variant="outline" size="sm">Kategori</x-button>
                    <x-button :href="route('admin.jenis-surat.index')" :navigate="true" variant="outline" size="sm">Surat</x-button>
                    <x-button :href="route('admin.berita.index')" :navigate="true" variant="outline" size="sm">Berita</x-button>
                </div>
            </x-card>
        </div>
    </div>

    {{-- Section Breakdown Status + 5 Aktivitas Terbaru --}}
    <div class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-5" data-gsap="fade-up">
            <x-card title="Status Laporan GIS" subtitle="Distribusi laporan warga">
                <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                    @foreach ($laporanStatusCounts as $row)
                        <div class="flex items-center justify-between gap-2 py-1.5 border-b border-primary/[0.06] last:border-b-0 text-xs">
                            <x-badge :status="$row['enum']" />
                            <span class="font-mono font-bold text-ink tabular-nums">{{ number_format($row['count']) }}</span>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <x-card title="Status Surat Digital" subtitle="Distribusi layanan persuratan">
                <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                    @foreach ($suratStatusCounts as $row)
                        <div class="flex items-center justify-between gap-2 py-1.5 border-b border-primary/[0.06] last:border-b-0 text-xs">
                            <x-badge :status="$row['enum']" />
                            <span class="font-mono font-bold text-ink tabular-nums">{{ number_format($row['count']) }}</span>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        <div class="lg:col-span-5" data-gsap="fade-up">
            <x-card title="Aktivitas & Notifikasi Terbaru" subtitle="5 pemberitahuan sistem terakhir">
                @if ($aktivitasTerbaru->isEmpty())
                    <x-empty-state icon="bell" title="Belum ada aktivitas terbaru" description="Notifikasi sistem terbaru akan tampil di daftar ini." />
                @else
                    <div class="space-y-2.5">
                        @foreach ($aktivitasTerbaru as $notif)
                            <div class="p-3 rounded-xl bg-primary-softer/70 ring-1 ring-primary/[0.06] text-xs space-y-0.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink">{{ $notif->judul }}</span>
                                    <span class="text-[11px] text-ink-muted tabular-nums">{{ $notif->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="text-ink-soft">{{ $notif->pesan }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>

    {{-- Widget Kesehatan Infrastruktur Sistem --}}
    <div class="mt-5" data-gsap="fade-up">
        <x-card title="Status Infrastruktur Sistem" subtitle="Pemantauan koneksi database, Redis, antrean, dan penyimpanan publik">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                    <span class="font-semibold text-ink">Database</span>
                    <x-badge :tone="$health['db'] ? 'success' : 'danger'">{{ $health['db'] ? 'Terhubung' : 'Putus' }}</x-badge>
                </div>
                <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                    <span class="font-semibold text-ink">Redis</span>
                    <x-badge :tone="$health['redis'] ? 'success' : 'warning'">{{ $health['redis'] ? 'Aktif' : 'Standby' }}</x-badge>
                </div>
                <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                    <span class="font-semibold text-ink">Queue</span>
                    <x-badge tone="primary">{{ number_format($health['queue']) }} job</x-badge>
                </div>
                <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                    <span class="font-semibold text-ink">Storage Link</span>
                    <x-badge :tone="$health['storage'] ? 'success' : 'warning'">{{ $health['storage'] ? 'Terhubung' : 'Belum Link' }}</x-badge>
                </div>
            </div>
        </x-card>
    </div>
@endsection
