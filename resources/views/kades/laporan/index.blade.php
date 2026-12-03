@extends('layouts.kades')

@section('title', 'Manajemen Laporan — Kepala Desa')
@section('page-title', $viewMode === 'map' ? 'Peta Laporan Desa' : 'Pengajuan & Monitoring Laporan')
@section('page-subtitle', 'Tinjau laporan dari RT, berikan instruksi penanganan, pantau progres, atau validasi penyelesaian')

@if ($viewMode === 'map')
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @endpush
@endif

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Bar Tabs & Switch Mode Peta / Tabel --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="inline-flex flex-wrap p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                @php
                    $tabs = [
                        'menunggu' => 'Menunggu Keputusan',
                        'proses' => 'Dalam Proses',
                        'selesai' => 'Selesai',
                        'semua' => 'Semua',
                    ];
                @endphp
                @foreach ($tabs as $tKey => $tLabel)
                    <a
                        href="{{ route('kades.laporan.index', ['tab' => $tKey]) }}"
                        wire:navigate
                        @class([
                            'px-4 py-2 rounded-full text-xs font-semibold transition-all',
                            'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $viewMode === 'list' && $activeTab === $tKey,
                            'text-ink-soft hover:text-primary' => ! ($viewMode === 'list' && $activeTab === $tKey),
                        ])
                    >
                        {{ $tLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <x-button
                    :href="route('kades.laporan.index', ['tab' => $activeTab])"
                    :navigate="true"
                    :variant="$viewMode === 'list' ? 'primary' : 'outline'"
                    size="sm"
                    icon="list"
                >
                    Daftar
                </x-button>
                <x-button
                    :href="route('kades.laporan.index', ['view' => 'map'])"
                    :navigate="true"
                    :variant="$viewMode === 'map' ? 'primary' : 'outline'"
                    size="sm"
                    icon="map-pin"
                >
                    Peta GIS
                </x-button>
            </div>
        </div>

        {{-- Filter RT, Kategori, Tanggal --}}
        <form method="GET" action="{{ route('kades.laporan.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            @if ($viewMode === 'map')
                <input type="hidden" name="view" value="map">
            @endif

            <select name="rt_id" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Wilayah RT</option>
                @foreach ($rtList as $rt)
                    <option value="{{ $rt->id }}" @selected((string) request('rt_id') === (string) $rt->id)>{{ $rt->nama }}</option>
                @endforeach
            </select>

            <select name="kategori_id" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriList as $kat)
                    <option value="{{ $kat->id }}" @selected((string) request('kategori_id') === (string) $kat->id)>{{ $kat->nama }}</option>
                @endforeach
            </select>

            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Dari tanggal">
            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Sampai tanggal">

            <x-button type="submit" variant="secondary" size="md" icon="filter" class="w-full sm:w-auto">Filter</x-button>
            @if (request()->hasAny(['rt_id', 'kategori_id', 'tanggal_dari', 'tanggal_sampai', 'status']))
                <x-button :href="route('kades.laporan.index', ['view' => $viewMode === 'map' ? 'map' : null])" :navigate="true" variant="ghost" size="md" class="w-full sm:w-auto">Reset</x-button>
            @endif
        </form>

        @if ($viewMode === 'map')
            <x-card title="Peta Sebaran Laporan Desa" subtitle="Klik penanda lokasi untuk melihat detail laporan dan progres penanganannya">
                <div id="kades-laporan-map" class="w-full h-[520px] rounded-2xl overflow-hidden ring-1 ring-primary/[0.1]"></div>
            </x-card>
        @else
            <x-card :flush="true">
                @if ($laporan->isEmpty())
                    <x-empty-state
                        icon="clipboard-list"
                        title="Tidak ada laporan di kategori ini"
                        description="Ubah tab atau filter wilayah/kategori untuk melihat data laporan lain."
                    />
                @else
                    <div class="table-scroll hidden xl:block overflow-x-auto" tabindex="0" role="region" aria-label="Tabel laporan, geser horizontal untuk melihat kolom lainnya">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                    <th class="px-6 py-3.5">Nomor &amp; Judul</th>
                                    <th class="px-6 py-3.5">Kategori / RT</th>
                                    @if ($activeTab === 'proses')
                                        <th class="px-6 py-3.5">Penanggung Jawab &amp; Progres</th>
                                        <th class="px-6 py-3.5">Target Selesai</th>
                                    @else
                                        <th class="px-6 py-3.5">Tanggal</th>
                                    @endif
                                    <th class="px-6 py-3.5">Status</th>
                                    <th class="px-6 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-primary/[0.06] text-sm">
                                @foreach ($laporan as $item)
                                    <tr class="hover:bg-primary-light/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</div>
                                            <a href="{{ route('kades.laporan.show', $item) }}" wire:navigate class="font-semibold text-ink hover:text-primary">{{ $item->judul }}</a>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <div class="font-medium text-ink">{{ $item->kategori?->nama ?? '-' }}</div>
                                            <div class="text-ink-soft">{{ $item->rt?->nama ?? '-' }}</div>
                                        </td>
                                        @if ($activeTab === 'proses')
                                            <td class="px-6 py-4 text-xs">
                                                <div class="font-semibold text-ink">{{ $item->instruksi_penanggung_jawab ?? 'Tim Desa' }}</div>
                                                <div class="text-ink-soft truncate max-w-xs">{{ $item->catatan_rt ?? $item->catatan_kades ?? '-' }}</div>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">
                                                {{ $item->instruksi_target_selesai?->format('d M Y') ?? '-' }}
                                            </td>
                                        @else
                                            <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ $item->created_at?->format('d M Y') }}</td>
                                        @endif
                                        <td class="px-6 py-4"><x-badge :status="$item->status" /></td>
                                        <td class="px-6 py-4 text-right">
                                            <x-button :href="route('kades.laporan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">
                                                Lihat Detail
                                            </x-button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="xl:hidden divide-y divide-primary/[0.06]">
                        @foreach ($laporan as $item)
                            <div class="p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-mono text-[11px] font-bold text-primary">{{ $item->nomor_laporan }}</p>
                                        <a href="{{ route('kades.laporan.show', $item) }}" wire:navigate class="mt-0.5 block font-semibold text-sm text-ink hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary rounded">
                                            {{ $item->judul }}
                                        </a>
                                    </div>
                                    <x-badge :status="$item->status" />
                                </div>

                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft">
                                    <span class="font-medium text-ink">{{ $item->kategori?->nama ?? '-' }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span>{{ $item->rt?->nama ?? '-' }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span class="tabular-nums">{{ $item->created_at?->format('d M Y') }}</span>
                                </div>

                                @if ($activeTab === 'proses')
                                    <div class="rounded-xl bg-primary-softer/70 px-3 py-2 text-xs">
                                        <p class="font-semibold text-ink">{{ $item->instruksi_penanggung_jawab ?? 'Tim Desa' }}</p>
                                        <p class="text-ink-soft mt-0.5">{{ $item->catatan_rt ?? $item->catatan_kades ?? '-' }}</p>
                                        <p class="text-ink-soft mt-1 tabular-nums">Target: {{ $item->instruksi_target_selesai?->format('d M Y') ?? '-' }}</p>
                                    </div>
                                @endif

                                <x-button :href="route('kades.laporan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye" class="w-full">
                                    Lihat Detail
                                </x-button>
                            </div>
                        @endforeach
                    </div>

                    @if ($laporan->hasPages())
                        <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $laporan->links() }}</div>
                    @endif
                @endif
            </x-card>
        @endif
    </div>
@endsection

@if ($viewMode === 'map')
    @push('scripts')
        <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => initKadesLaporanMap());
            document.addEventListener('livewire:navigated', () => initKadesLaporanMap());

            function initKadesLaporanMap() {
                const container = document.getElementById('kades-laporan-map');
                if (!container || typeof L === 'undefined') return;
                if (container._leafletMap) container._leafletMap.remove();

                const lat = {{ (float) pengaturan('koordinat_lat', -7.150975) }};
                const lng = {{ (float) pengaturan('koordinat_lng', 110.140259) }};
                const zoom = {{ (int) pengaturan('zoom_default', 14) }};

                const map = L.map(container).setView([lat, lng], zoom);
                container._leafletMap = map;

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                const points = @json($mapPoints);
                const group = L.featureGroup();

                points.forEach((p) => {
                    if (!p.latitude || !p.longitude) return;
                    const marker = L.marker([p.latitude, p.longitude]).bindPopup(
                        `<div style="min-width:190px;font-family:sans-serif;font-size:12px;">
                            <strong>${p.nomor}</strong><br>
                            <span>${p.judul}</span><br>
                            <small>${p.kategori} · ${p.rt} · ${p.status}</small><br>
                            <a href="${p.url}" style="color:#1B5E3B;font-weight:600;">Buka Detail &rarr;</a>
                        </div>`
                    );
                    marker.addTo(group);
                });

                if (group.getLayers().length > 0) {
                    group.addTo(map);
                    map.fitBounds(group.getBounds(), { padding: [30, 30], maxZoom: 16 });
                }
            }
        </script>
    @endpush
@endif
