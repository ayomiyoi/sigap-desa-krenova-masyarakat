@extends('layouts.app')

@section('title', 'Peta Wilayah Desa — SIGAP')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6" data-gsap="fade-up">
            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">PEMETAAN SPASIAL</p>
            <h1 class="font-heading text-[28px] font-extrabold tracking-tightest text-ink mt-1">Peta Wilayah & Batas RT</h1>
            <p class="text-sm text-ink-soft mt-1">
                Visualisasi spasial wilayah {{ $desa?->nama ?? 'desa' }} berbasis OpenStreetMap & GeoJSON.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-8" data-gsap="fade-up">
                <x-card :flush="true">
                    <div id="sigap-public-map" class="w-full h-[460px] lg:h-[580px] bg-primary-softer"></div>
                </x-card>
            </div>

            <div class="lg:col-span-4" data-gsap="fade-up">
                <x-card title="Daftar Wilayah RT" subtitle="{{ $rt->count() }} wilayah RT terdaftar">
                    @if ($rt->isEmpty())
                        <x-empty-state
                            icon="map-pin"
                            title="Data RT belum tersedia"
                            description="Admin dapat menambahkan wilayah dan data GeoJSON melalui panel Admin."
                        />
                    @else
                        <div class="space-y-2.5 max-h-[480px] overflow-y-auto pr-1">
                            @foreach ($rt as $item)
                                <button
                                    type="button"
                                    onclick="window.focusSigapRt && window.focusSigapRt({{ $item->id }})"
                                    class="w-full text-left p-3.5 rounded-[12px] bg-primary-softer/50 ring-1 ring-primary/[0.06] hover:bg-primary-light/60 hover:-translate-y-0.5 transition-all flex items-center justify-between gap-3 cursor-pointer"
                                >
                                    <div>
                                        <p class="font-heading text-sm font-bold text-ink">{{ $item->nama }}</p>
                                        <p class="text-xs text-ink-soft">
                                            {{ $item->parent?->nama ?? 'Induk belum diatur' }}
                                            @if ($item->kode) · Kode {{ $item->kode }} @endif
                                        </p>
                                    </div>
                                    <x-badge :tone="$item->geojson ? 'success' : 'neutral'">
                                        {{ $item->geojson ? 'GeoJSON' : 'Kosong' }}
                                    </x-badge>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('sigap-public-map');
            if (!container || typeof L === 'undefined') return;

            const defaultLat = {{ (float) pengaturan('koordinat_lat', -7.150975) }};
            const defaultLng = {{ (float) pengaturan('koordinat_lng', 110.140259) }};
            const defaultZoom = {{ (int) pengaturan('zoom_default', 14) }};
            const map = L.map(container).setView([defaultLat, defaultLng], defaultZoom);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const rtData = @json($rt);
            const fasilitasData = @json($fasilitas ?? []);
            const potensiData = @json($potensi ?? []);
            const layersById = {};
            const group = L.featureGroup().addTo(map);

            rtData.forEach((item) => {
                if (!item.geojson) return;
                try {
                    const layer = L.geoJSON(item.geojson, {
                        style: {
                            color: '#1B5E3B',
                            weight: 2,
                            fillColor: '#A7C957',
                            fillOpacity: 0.28,
                        }
                    }).bindPopup(`<strong>${item.nama}</strong>`);
                    layer.addTo(group);
                    layersById[item.id] = layer;
                } catch (e) {
                    // Abaikan GeoJSON tidak valid agar peta tetap tampil
                }
            });

            fasilitasData.forEach((f) => {
                if (!f.latitude || !f.longitude) return;
                const marker = L.circleMarker([f.latitude, f.longitude], {
                    radius: 7,
                    color: '#2563EB',
                    fillColor: '#2563EB',
                    fillOpacity: 0.85,
                    weight: 2,
                }).bindPopup(`<strong>${f.nama}</strong><br><small>Fasilitas: ${f.kategori}</small>`);
                marker.addTo(group);
            });

            potensiData.forEach((p) => {
                if (!p.latitude || !p.longitude) return;
                const marker = L.circleMarker([p.latitude, p.longitude], {
                    radius: 7,
                    color: '#1B5E3B',
                    fillColor: '#A7C957',
                    fillOpacity: 0.9,
                    weight: 2,
                }).bindPopup(`<strong>${p.nama}</strong><br><small>Potensi: ${p.tipe}</small>`);
                marker.addTo(group);
            });

            if (group.getLayers().length > 0) {
                map.fitBounds(group.getBounds(), { padding: [24, 24] });
            }

            window.focusSigapRt = (id) => {
                const target = layersById[id];
                if (target) {
                    map.fitBounds(target.getBounds(), { padding: [32, 32] });
                    target.openPopup();
                }
            };
        });
    </script>
@endpush
