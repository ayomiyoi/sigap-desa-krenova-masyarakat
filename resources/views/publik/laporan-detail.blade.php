@extends('layouts.app')

@section('title', $laporan->judul.' — Laporan Publik SIGAP')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-5" data-gsap="fade-up">
            <x-button :href="route('publik.laporan')" variant="outline" size="sm" icon="arrow-left">
                Kembali ke Laporan Publik
            </x-button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7 space-y-5" data-gsap="fade-up">
                <x-card>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <span class="text-xs font-mono text-ink-muted tabular-nums">{{ $laporan->nomor_laporan }}</span>
                        <x-badge :status="$laporan->status" />
                    </div>

                    <h1 class="font-heading text-2xl font-extrabold tracking-tightest text-ink">{{ $laporan->judul }}</h1>

                    <div class="mt-3 flex flex-wrap gap-3 text-xs text-ink-soft">
                        <span class="inline-flex items-center gap-1">
                            <i data-lucide="tag" class="w-3.5 h-3.5 text-primary"></i>
                            {{ $laporan->kategori?->nama ?? '-' }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-primary"></i>
                            {{ $laporan->rt?->nama ?? '-' }}
                        </span>
                        <span class="inline-flex items-center gap-1 text-primary font-medium">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            Pelapor Anonim
                        </span>
                    </div>

                    <div class="mt-5 pt-5 border-t border-primary/[0.06] text-sm text-ink leading-relaxed whitespace-pre-line">
                        {{ $laporan->deskripsi }}
                    </div>

                    @if ($laporan->alamat_lokasi)
                        <div class="mt-4 p-3.5 rounded-2xl bg-primary-softer ring-1 ring-primary/[0.08] text-xs text-ink-soft">
                            <strong class="text-ink">Lokasi:</strong> {{ $laporan->alamat_lokasi }}
                        </div>
                    @endif
                </x-card>

                @if ($laporan->catatan_rt || $laporan->catatan_kades)
                    <x-card title="Catatan Penanganan">
                        <div class="space-y-3 text-sm">
                            @if ($laporan->catatan_rt)
                                <div class="p-3.5 rounded-2xl bg-primary-softer ring-1 ring-primary/[0.06]">
                                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">CATATAN KETUA RT</p>
                                    <p class="text-ink mt-1">{{ $laporan->catatan_rt }}</p>
                                </div>
                            @endif
                            @if ($laporan->catatan_kades)
                                <div class="p-3.5 rounded-2xl bg-primary-light/60 ring-1 ring-primary/15">
                                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary">INSTRUKSI / VALIDASI KEPALA DESA</p>
                                    <p class="text-ink mt-1">{{ $laporan->catatan_kades }}</p>
                                </div>
                            @endif
                        </div>
                    </x-card>
                @endif
            </div>

            <div class="lg:col-span-5" data-gsap="fade-up">
                <x-card title="Lokasi Kejadian (GIS)" :flush="true">
                    <div id="laporan-detail-map" class="w-full h-[360px] bg-primary-softer"></div>
                </x-card>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.getElementById('laporan-detail-map');
            if (!el || typeof L === 'undefined') return;

            const lat = {{ $laporan->latitude }};
            const lng = {{ $laporan->longitude }};
            const map = L.map(el).setView([lat, lng], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
            L.marker([lat, lng]).addTo(map).bindPopup(@json($laporan->judul)).openPopup();
        });
    </script>
@endpush
