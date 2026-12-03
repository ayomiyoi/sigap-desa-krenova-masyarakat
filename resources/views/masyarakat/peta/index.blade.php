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
    <style>
        #masyarakat-peta-laporan:fullscreen {
            width: 100vw;
            height: 100dvh;
            border-radius: 0;
        }
    </style>
@endpush

@section('content')
    @php
        $activeFilterCount = collect(['kategori_id', 'status', 'rt_id', 'tanggal_dari', 'tanggal_sampai'])
            ->filter(fn ($key) => filled(request($key)))
            ->count();
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        {{-- FR-PETA-05: Pilihan Tampilan Semua Laporan Publik vs Laporan Saya --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a
                    href="{{ route('masyarakat.peta.index', array_merge(request()->except(['scope', 'page']), ['scope' => 'publik'])) }}"
                    wire:navigate
                    @class([
                        'inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold transition-all focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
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
                        'inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold transition-all focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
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
        <div x-data="{ filtersOpen: {{ $activeFilterCount > 0 ? 'true' : 'false' }} }">
            <x-card title="Filter Peta Laporan" subtitle="Saring sebaran laporan berdasarkan kategori, status, RT, atau rentang tanggal">
                <x-slot:actions>
                    <button
                        type="button"
                        @click="filtersOpen = !filtersOpen"
                        class="lg:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary-light/70 text-[11px] font-semibold text-primary ring-1 ring-primary/15 cursor-pointer"
                        :aria-expanded="filtersOpen.toString()"
                    >
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                        <span x-text="filtersOpen ? 'Tutup Filter' : 'Buka Filter'">Buka Filter</span>
                        @if ($activeFilterCount > 0)
                            <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-primary text-white text-[10px] font-bold tabular-nums">{{ $activeFilterCount }}</span>
                        @endif
                    </button>
                </x-slot:actions>

                <form
                    id="peta-filter-form"
                    method="GET"
                    action="{{ route('masyarakat.peta.index') }}"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end"
                    :class="filtersOpen ? '' : 'hidden lg:grid'"
                >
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
        </div>

        {{-- Peta Interaktif + Legenda Warna Status --}}
        <x-card title="Sebaran Titik Laporan" subtitle="Klik penanda pada peta untuk melihat ringkasan dan membuka halaman detail (identitas pelapor lain dirahasiakan)">
            <x-slot:actions>
                <button
                    type="button"
                    id="sigap-peta-locate"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary-light/70 text-[11px] font-semibold text-primary ring-1 ring-primary/15 hover:bg-primary-light cursor-pointer transition-colors"
                >
                    <i data-lucide="crosshair" class="w-3.5 h-3.5"></i>
                    <span>Lokasi Saya</span>
                </button>
                <button
                    type="button"
                    id="sigap-peta-fullscreen"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white text-[11px] font-semibold text-ink-soft ring-1 ring-primary/15 hover:text-primary hover:bg-primary-light/60 cursor-pointer transition-colors"
                >
                    <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Layar Penuh</span>
                </button>
            </x-slot:actions>

            <div id="masyarakat-peta-laporan" class="isolate w-full h-[52dvh] min-h-[300px] lg:h-[420px] rounded-2xl overflow-hidden ring-1 ring-primary/[0.1] bg-primary-softer"></div>
            <p id="sigap-peta-status" class="hidden mt-3 rounded-xl bg-warning/10 ring-1 ring-warning/25 px-3 py-2 text-[11px] font-medium text-ink"></p>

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

            const locateBtn = document.getElementById('sigap-peta-locate');
            const fullscreenBtn = document.getElementById('sigap-peta-fullscreen');
            const statusEl = document.getElementById('sigap-peta-status');
            let userMarker = null;
            let userAccuracy = null;

            const showMapStatus = (message, tone = 'warning') => {
                if (!statusEl) return;
                statusEl.textContent = message;
                statusEl.classList.remove('hidden', 'bg-warning/10', 'ring-warning/25', 'bg-success/10', 'ring-success/25', 'text-success');
                statusEl.classList.add(
                    ...(tone === 'success'
                        ? ['bg-success/10', 'ring-success/25', 'text-success']
                        : ['bg-warning/10', 'ring-warning/25'])
                );
            };

            if (locateBtn && !locateBtn.dataset.bound) {
                locateBtn.dataset.bound = '1';
                const label = locateBtn.querySelector('span');
                const originalLabel = label ? label.textContent : '';

                const resetButton = () => {
                    locateBtn.disabled = false;
                    locateBtn.classList.remove('opacity-60', 'cursor-wait');
                    if (label) label.textContent = originalLabel;
                };

                locateBtn.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        showMapStatus('Peramban ini tidak mendukung GPS. Gunakan peta secara manual.');
                        return;
                    }

                    locateBtn.disabled = true;
                    locateBtn.classList.add('opacity-60', 'cursor-wait');
                    if (label) label.textContent = 'Mencari...';
                    showMapStatus('Mengambil lokasi GPS Anda...');

                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            const { latitude, longitude, accuracy } = position.coords;

                            if (userMarker) map.removeLayer(userMarker);
                            if (userAccuracy) map.removeLayer(userAccuracy);

                            userAccuracy = L.circle([latitude, longitude], {
                                radius: Number.isFinite(accuracy) ? accuracy : 30,
                                color: '#2563EB',
                                weight: 1.5,
                                fillColor: '#2563EB',
                                fillOpacity: 0.08,
                                interactive: false,
                            }).addTo(map);

                            userMarker = L.circleMarker([latitude, longitude], {
                                radius: 8,
                                color: '#ffffff',
                                weight: 3,
                                fillColor: '#2563EB',
                                fillOpacity: 1,
                            }).addTo(map).bindPopup(
                                `<div style="font-family:Inter,sans-serif;font-size:12px;line-height:1.5;">
                                    <strong style="color:#0F1A14;">Lokasi Anda saat ini</strong><br>
                                    <span style="color:#5B6670;">${latitude.toFixed(6)}, ${longitude.toFixed(6)}</span>
                                </div>`
                            ).openPopup();

                            map.flyTo([latitude, longitude], Math.max(map.getZoom(), 17), { duration: 0.8 });
                            showMapStatus(
                                `Lokasi ditemukan${Number.isFinite(accuracy) ? ` · akurasi ±${Math.round(accuracy)} m` : ''}.`,
                                'success'
                            );
                            window.setTimeout(() => statusEl && statusEl.classList.add('hidden'), 6000);
                            resetButton();
                        },
                        (error) => {
                            showMapStatus(
                                error && error.code === 1
                                    ? 'Izin lokasi ditolak. Aktifkan izin lokasi pada peramban untuk melihat posisi Anda.'
                                    : 'Lokasi GPS gagal diambil. Coba lagi atau geser peta secara manual.'
                            );
                            resetButton();
                        },
                        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                    );
                });
            }

            if (fullscreenBtn && !fullscreenBtn.dataset.bound) {
                fullscreenBtn.dataset.bound = '1';
                fullscreenBtn.addEventListener('click', async () => {
                    try {
                        if (document.fullscreenElement) {
                            await document.exitFullscreen();
                        } else {
                            await container.requestFullscreen();
                        }
                    } catch (_) {
                        showMapStatus('Mode layar penuh tidak didukung peramban ini.');
                    }
                });
            }

            if (!window.__sigapPetaFullscreenBound) {
                window.__sigapPetaFullscreenBound = true;
                document.addEventListener('fullscreenchange', () => {
                    const activeMapContainer = document.getElementById('masyarakat-peta-laporan');
                    if (activeMapContainer && activeMapContainer._leafletMap) {
                        window.setTimeout(() => activeMapContainer._leafletMap.invalidateSize(), 250);
                    }
                });
            }

            window.setTimeout(() => map.invalidateSize(), 250);
        }
    </script>
@endpush
