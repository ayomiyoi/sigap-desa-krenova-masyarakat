@extends('layouts.app')

@section('title', 'Laporan Publik — SIGAP')

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6" data-gsap="fade-up">
            <div>
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">TRANSPARANSI</p>
                <h1 class="font-heading text-[28px] font-extrabold tracking-tightest text-ink mt-1">Laporan Publik</h1>
                <p class="text-sm text-ink-soft mt-1">Pantau progres penanganan aspirasi warga secara terbuka dengan identitas pelapor yang disamarkan.</p>
            </div>

            <x-button :href="route('login')" variant="primary" size="md" icon="plus">
                Buat Laporan
            </x-button>
        </div>

        @if ($laporan->isEmpty())
            <x-card data-gsap="fade-up">
                <x-empty-state
                    icon="clipboard-list"
                    title="Belum ada laporan terverifikasi"
                    description="Laporan masyarakat yang telah diverifikasi RT akan ditampilkan di sini untuk transparansi publik."
                />
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" data-gsap="fade-up">
                @foreach ($laporan as $item)
                    <x-card :interactive="true" class="flex flex-col justify-between h-full">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-xs font-mono text-ink-muted tabular-nums">{{ $item->nomor_laporan }}</span>
                                <x-badge :status="$item->status" />
                            </div>

                            <h2 class="font-heading text-base font-bold tracking-tightest text-ink">
                                <a href="{{ route('publik.laporan.detail', $item) }}" class="hover:text-primary transition-colors">
                                    {{ $item->judul }}
                                </a>
                            </h2>

                            <p class="text-sm text-ink-soft mt-2 line-clamp-3 leading-relaxed">
                                {{ $item->deskripsi }}
                            </p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-primary/[0.06] flex flex-wrap items-center justify-between gap-2 text-xs text-ink-soft">
                            <span class="inline-flex items-center gap-1.5 min-w-0">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-primary shrink-0"></i>
                                {{ $item->rt?->nama ?? '-' }} · {{ $item->kategori?->nama ?? '-' }}
                            </span>
                            <a href="{{ route('publik.laporan.detail', $item) }}" class="group shrink-0 font-semibold text-primary hover:text-primary-dark inline-flex items-center gap-1 rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                <span>Detail</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5"></i>
                            </a>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="mt-6">{{ $laporan->links() }}</div>
        @endif
    </div>
@endsection
