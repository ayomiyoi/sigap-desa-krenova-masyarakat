@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Peta Laporan — SIGAP')
@section('page-title', 'Peta Laporan')
@section('page-subtitle', 'Sebaran lokasi laporan lingkungan desa dengan warna status dan klaster')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" crossorigin="">
@endpush

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- FR-PETA-05: Pilihan Tampilan Semua Laporan Publik vs Laporan Saya --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a
                    href="{{ route('masyarakat.peta.index', array_merge(request()->except(['scope', 'page']), ['scope' => 'publik'])) }}"
                    wire:navigate
                    @class([
                        'inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $scope === 'publik',
                        'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $scope !== 'publik',
                    ])
                >
                    <i data-lucide="globe" class="w-3.5 h-3.5"></i>
                    <span>Semua Laporan Publik</span>
                </a>
                <a
                    href="{{ route('masyarakat.peta.index', array_merge(request()->except(['scope', 'page']), ['scope' => 'saya'])) }}"
                    wire:navigate
                    @class([
                        'inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $scope === 'saya',
                        'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $scope !== 'saya',
                    ])
                >
                    <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                    <span>Laporan Saya</span>
                </a>
            </div>

            <div class="text-xs text-ink-soft">
                Menampilkan <strong id="peta-marker-count" class="text-ink tabular-nums">{{ count($markers) }}</strong> titik laporan
            </div>
        </div>

        {{-- FR-PETA-03: Filter Kategori, Status, RT, dan Rentang Waktu --}}
        <x-card title="Filter Peta Laporan" subtitle="Saring sebaran laporan berdasarkan kategori, status, RT, atau rentang tanggal">
            <form id="peta-filter-form" method="GET" action="{{ route('masyarakat.peta.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="scope" value="{{ $scope }}">

                <x-select label="Kategori" name="kategori_id">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->id }}" @selected((string) request('kategori_id') === (string) $kat->id)>{{ $kat->nama }}</option>
                    @endforeach
                </x-select>

                <x-select label="Status" name="status">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </x-select>

                <x-select label="Wilayah RT" name="rt_id">
                    <option value="">Semua RT</option>
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}" @selected((string) request('rt_id') === (string) $rt->id)>{{ $rt->nama }}</option>
                    @endforeach
                </x-select>

                <x-input label="Dari Tanggal" name="tanggal_dari" type="date" :value="request('tanggal_dari')" />
                <x-input label="Sampai Tanggal" name="tanggal_sampai" type="date" :value="request('tanggal_sampai')" />

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary" size="md" icon="filter" class="flex-1">Terapkan</x-button>
                    @if (request()->hasAny(['kategori_id', 'status', 'rt_id', 'tanggal_dari', 'tanggal_sampai']))
                        <x-button :href="route('masyarakat.peta.index', ['scope' => $scope])" :navigate="true" variant="ghost" size="md" icon="rotate-ccw">Reset</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        {{-- Peta Interaktif + Legenda Warna Status --}}
        <x-card title="Sebaran Titik Laporan" subtitle="Klik penanda pada peta untuk melihat ringkasan dan membuka halaman detail (identitas pelapor lain dirahasiakan)">
            <div id="masyarakat-peta-laporan" class="w-full h-[500px] rounded-2xl overflow-hidden ring-1 ring-primary/[0.1] bg-primary-softer"></div>

            <div class="mt-4 pt-4 border-t border-primary/[0.06] flex flex-wrap items-center gap-4 text-xs">
                <span class="font-bold uppercase tracking-[0.06em] text-primary/60 text-[10.5px]">Legenda Status:</span>
                @foreach ($legendItems as $legend)
                    <span class="inline-flex items-center gap-1.5 text-ink-soft">
                        <span class="w-3 h-3 rounded-full ring-2 ring-white shadow-sm" style="background-color: {{ $legend['color'] }};"></span>
                        <span>{{ $legend['label'] }}</span>
                    </span>
                @endforeach
            </div>
        </x-card>
    </div>
@endsection

@push('scripts')
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script defer src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => initMasyarakatPetaLaporan());
        document.addEventListener('livewire:navigated', () => initMasyarakatPetaLaporan());

        function initMasyarakatPetaLaporan() {
            const container = document.getElementById('masyarakat-peta-laporan');
            if (!container || typeof L === 'undefined') return;
            if (container._leafletMap) container._leafletMap.remove();

            const defaultLat = {{ (float) pengaturan('koordinat_lat', -7.150975) }};
            const defaultLng = {{ (float) pengaturan('koordinat_lng', 110.140259) }};
            const defaultZoom = {{ (int) pengaturan('zoom_default', 14) }};

            const map = L.map(container).setView([defaultLat, defaultLng], defaultZoom);
            container._leafletMap = map;

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const escapeHtml = (str) => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const createColoredIcon = (color) => L.divIcon({
                className: 'sigap-status-pin',
                html: `<span style="display:block;width:16px;height:16px;border-radius:9999px;background:${escapeHtml(color)};border:2.5px solid #ffffff;box-shadow:0 2px 6px rgba(15,26,20,0.35);"></span>`,
                iconSize: [16, 16],
                iconAnchor: [8, 8],
                popupAnchor: [0, -8],
            });

            const clusterLayer = typeof L.markerClusterGroup === 'function'
                ? L.markerClusterGroup({ showCoverageOnHover: false, maxClusterRadius: 48 })
                : L.featureGroup();

            const markers = @json($markers);
            const bounds = [];

            markers.forEach((m) => {
                if (typeof m.latitude !== 'number' || typeof m.longitude !== 'number') return;

                const popupHtml = `
                    <div style="min-width:210px;font-family:Inter,sans-serif;font-size:12px;line-height:1.45;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:4px;">
                            <strong style="color:#0F1A14;">${escapeHtml(m.kategori)}</strong>
                            <span style="padding:2px 8px;border-radius:9999px;font-size:10.5px;font-weight:700;color:#fff;background:${escapeHtml(m.warna)};">${escapeHtml(m.status_label)}</span>
                        </div>
                        <div style="font-weight:600;color:#0F1A14;margin-bottom:2px;">${escapeHtml(m.judul)}</div>
                        <div style="color:#5B6670;font-size:11px;margin-bottom:6px;">
                            ${escapeHtml(m.lokasi_umum)} · ${escapeHtml(m.tanggal)}
                        </div>
                        <a href="${escapeHtml(m.detail_url)}" style="color:#1B5E3B;font-weight:600;text-decoration:none;">
                            Lihat Detail Laporan &rarr;
                        </a>
                    </div>
                `;

                const marker = L.marker([m.latitude, m.longitude], {
                    icon: createColoredIcon(m.warna),
                }).bindPopup(popupHtml);

                clusterLayer.addLayer(marker);
                bounds.push([m.latitude, m.longitude]);
            });

            clusterLayer.addTo(map);

            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [36, 36], maxZoom: 16 });
            }
        }
    </script>
@endpush
