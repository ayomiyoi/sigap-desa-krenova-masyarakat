@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Dashboard Masyarakat — SIGAP')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan laporan dan layanan surat Anda')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Hero Panel Gradient --}}
        <div class="rounded-[22px] bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-6 sm:p-8 shadow-green flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold uppercase tracking-[0.08em]">
                    <i data-lucide="sprout" class="w-3.5 h-3.5"></i>
                    <span>Portal Masyarakat</span>
                </div>
                <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tightest">
                    {{ $sapaan }}, {{ $namaUser }}
                </h2>
                <p class="text-sm text-white/85 leading-relaxed">
                    Anda memiliki <strong class="tabular-nums">{{ number_format($laporan['laporan_menunggu']) }}</strong> laporan baru,
                    <strong class="tabular-nums">{{ number_format($laporan['laporan_dalam_proses']) }}</strong> laporan sedang ditangani,
                    dan <strong class="tabular-nums">{{ number_format($laporan['laporan_selesai']) }}</strong> laporan sudah selesai.
                    Pantau progres penanganan dan ajukan surat digital Anda kapan saja.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-button :href="route('masyarakat.laporan.create')" :navigate="true" variant="secondary" size="md" icon="plus">
                    Buat Laporan
                </x-button>
                <x-button :href="route('masyarakat.surat.index')" :navigate="true" variant="outline" size="md" icon="file-check" class="bg-white/95 border-0">
                    Ajukan Surat
                </x-button>
            </div>
        </div>

        {{-- Statistik Laporan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center">
                        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    </div>
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">Total Laporan</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($laporan['total_laporan']) }}</p>
                    <span class="text-xs text-ink-soft">Milik Anda</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-warning/10 text-warning flex items-center justify-center">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                    </div>
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">Laporan Menunggu</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($laporan['laporan_menunggu']) }}</p>
                    <span class="text-xs text-ink-soft">Status Baru</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-info/10 text-info flex items-center justify-center">
                        <i data-lucide="loader" class="w-5 h-5"></i>
                    </div>
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">Laporan Dalam Proses</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($laporan['laporan_dalam_proses']) }}</p>
                    <span class="text-xs text-ink-soft">Dalam Penanganan</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-success/10 text-success flex items-center justify-center">
                        <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                    </div>
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">Laporan Selesai</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($laporan['laporan_selesai']) }}</p>
                    <span class="text-xs text-ink-soft">Status Selesai</span>
                </div>
            </div>
        </div>

        {{-- Pengajuan Surat Aktif & Notifikasi Terbaru --}}
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <x-card title="Pengajuan Surat Aktif" subtitle="Status pengajuan surat terbaru Anda">
                @if ($suratAktif)
                    <a href="{{ route('masyarakat.pengajuan.show', $suratAktif) }}" wire:navigate class="flex items-center justify-between gap-3 group">
                        <div class="min-w-0">
                            <p class="font-heading font-bold text-ink truncate group-hover:text-primary transition-colors">{{ $suratAktif->jenis?->nama }}</p>
                            <p class="text-xs text-ink-soft mt-0.5">Pengajuan surat Anda sedang berjalan.</p>
                        </div>
                        <x-badge :status="$suratAktif->status" />
                    </a>
                @else
                    <x-empty-state
                        icon="file-check"
                        title="Belum ada pengajuan surat"
                        description="Ajukan layanan surat digital Anda untuk mempermudah proses administrasi di desa."
                    />
                @endif
            </x-card>

            <x-card title="Notifikasi Terbaru" subtitle="Kabar terbaru dari penanganan laporan dan surat">
                <x-slot:actions>
                    <a href="{{ route('masyarakat.notifikasi.index') }}" wire:navigate class="text-xs font-semibold text-primary hover:underline">
                        Lihat Semua
                    </a>
                </x-slot:actions>

                @forelse ($notifikasiTerbaru as $notifikasi)
                    <a href="{{ route('masyarakat.notifikasi.show', $notifikasi) }}" class="block py-3 first:pt-0 last:pb-0 border-b border-primary/[0.06] last:border-b-0 group">
                        <div class="flex items-center gap-2">
                            @if ($notifikasi->read_at === null)
                                <span class="w-2 h-2 rounded-full bg-primary shrink-0"></span>
                            @endif
                            <p class="font-semibold text-ink group-hover:text-primary transition-colors">{{ $notifikasi->judul }}</p>
                        </div>
                        <p class="text-ink-soft mt-0.5 text-xs leading-relaxed">{{ $notifikasi->pesan }}</p>
                    </a>
                @empty
                    <x-empty-state
                        icon="bell"
                        title="Belum ada notifikasi"
                        description="Notifikasi status laporan dan pengajuan surat akan muncul di sini."
                    />
                @endforelse
            </x-card>

            <x-card title="Pengumuman Desa / RT" subtitle="Kabar terbaru dari pemerintah desa">
                @if ($pengumumanList->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($pengumumanList as $pengumuman)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08]">
                                <p class="font-semibold text-sm text-ink">{{ $pengumuman->judul }}</p>
                                @if ($pengumuman->ringkasan)
                                    <p class="text-xs text-ink-soft mt-1 leading-relaxed">{{ \Illuminate\Support\Str::limit((string) $pengumuman->ringkasan, 140) }}</p>
                                @endif
                                <p class="text-[11px] text-ink-muted mt-1.5 tabular-nums">{{ ($pengumuman->published_at?->format('d M Y')) ?? '-' }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-empty-state
                        icon="megaphone"
                        title="Belum Ada Pengumuman"
                        description="Pengumuman dari RT atau desa akan ditampilkan di sini."
                    />
                @endif
            </x-card>
        </div>
    </div>
@endsection
