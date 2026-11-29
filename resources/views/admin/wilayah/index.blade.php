@extends('layouts.admin')

@section('title', 'Wilayah & GIS — Admin SIGAP')
@section('page-title', 'Wilayah & GIS')
@section('page-subtitle', 'Kelola hierarki Desa, Dusun, RW, RT beserta batas poligon GeoJSON')

@php
    $overviewFeatures = $wilayah->filter(fn ($w) => filled($w->geojson))->map(fn ($w) => [
        'id' => $w->id,
        'nama' => $w->nama,
        'tipe' => $w->tipe,
        'kode' => $w->kode,
        'geojson' => $w->geojson,
        'edit_url' => route('admin.wilayah.edit', $w),
    ])->values();
@endphp

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" crossorigin="">
@endpush

@section('content')
    <div class="space-y-6" data-gsap="fade-up">
        <div class="rounded-[22px] bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft overflow-hidden">
            <div class="px-5 py-4 border-b border-primary/[0.06] bg-primary-softer/50 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-heading font-bold text-base text-ink">Peta Cakupan Wilayah Desa</h2>
                    <p class="text-xs text-ink-soft mt-0.5">Klik bidang poligon di peta untuk langsung menyunting batas di Studio Peta penuh, atau tambahkan wilayah baru.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onclick="window.SigapWilayahOverview?.locateMe()"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full bg-white ring-1 ring-primary/15 text-xs font-semibold text-primary hover:bg-primary-light/60 transition cursor-pointer"
                    >
                        <i data-lucide="locate-fixed" class="w-3.5 h-3.5"></i>
                        Zoom GPS Saya
                    </button>
                    <x-button :href="route('admin.wilayah.create')" variant="primary" size="sm" icon="map">
                        Buka Studio Tambah Wilayah
                    </x-button>
                </div>
            </div>

            <div id="wilayah-overview-map" class="w-full h-72 sm:h-80 bg-primary-softer"></div>
        </div>

        <livewire:admin.wilayah-table />
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js" crossorigin=""></script>
    <script>
        window.SigapWilayahEditor = {
            map: null,
            drawnItems: null,
            drawHandler: null,
            defaultLat: {{ (float) pengaturan('koordinat_lat', -7.150975) }},
            defaultLng: {{ (float) pengaturan('koordinat_lng', 110.140259) }},
            defaultZoom: {{ (int) pengaturan('zoom_default', 14) }},

            init() {
                const el = document.getElementById('wilayah-map-editor');
                if (!el || typeof L === 'undefined') return;

                if (this.map) {
                    this.map.remove();
                    this.map = null;
                }

                this.map = L.map(el).setView([this.defaultLat, this.defaultLng], this.defaultZoom);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(this.map);

                this.drawnItems = new L.FeatureGroup().addTo(this.map);

                if (L.Control && L.Control.Draw) {
                    this.map.addControl(new L.Control.Draw({
                        edit: { featureGroup: this.drawnItems, remove: true },
                        draw: {
                            polygon: { shapeOptions: { color: '#1B5E3B', fillColor: '#A7C957', fillOpacity: 0.35 } },
                            polyline: false,
                            rectangle: false,
                            circle: false,
                            marker: false,
                            circlemarker: false,
                        }
                    }));

                    this.map.on(L.Draw.Event.CREATED, (event) => {
                        this.drawnItems.clearLayers();
                        this.drawnItems.addLayer(event.layer);
                        this.syncTextarea(event.layer.toGeoJSON().geometry);
                    });

                    this.map.on(L.Draw.Event.EDITED, () => {
                        const layers = this.drawnItems.getLayers();
                        if (layers.length > 0) {
                            this.syncTextarea(layers[0].toGeoJSON().geometry);
                        }
                    });

                    this.map.on(L.Draw.Event.DELETED, () => {
                        if (this.drawnItems.getLayers().length === 0) {
                            this.clearGeojson();
                        }
                    });
                }

                this.loadFromTextarea();
                setTimeout(() => this.map && this.map.invalidateSize(), 200);
            },

            startDraw() {
                if (!this.map || !L.Draw || !L.Draw.Polygon) return;
                this.drawHandler = new L.Draw.Polygon(this.map, {
                    shapeOptions: { color: '#1B5E3B', fillColor: '#A7C957', fillOpacity: 0.35 }
                });
                this.drawHandler.enable();
            },

            loadFromTextarea() {
                const ta = document.getElementById('wilayah-geojson-input');
                if (!ta || !ta.value.trim() || !this.drawnItems) return;

                try {
                    const parsed = JSON.parse(ta.value);
                    const layer = L.geoJSON(parsed, {
                        style: { color: '#1B5E3B', weight: 2, fillColor: '#A7C957', fillOpacity: 0.35 }
                    });
                    this.drawnItems.clearLayers();
                    layer.eachLayer((l) => this.drawnItems.addLayer(l));
                    if (this.drawnItems.getLayers().length > 0) {
                        this.map.fitBounds(this.drawnItems.getBounds(), { padding: [20, 20] });
                    }
                } catch (e) {
                    // Biarkan error ditangani oleh validasi Laravel
                }
            },

            importFile(event) {
                const file = event.target.files?.[0];
                if (!file) return;

                const reader = new FileReader();
                reader.onload = (e) => {
                    try {
                        const parsed = JSON.parse(String(e.target?.result || ''));
                        const geom = parsed.type === 'Feature'
                            ? parsed.geometry
                            : (parsed.type === 'FeatureCollection' ? parsed.features?.[0]?.geometry : parsed);
                        if (!geom) return;
                        this.syncTextarea(geom);
                        this.loadFromTextarea();
                    } catch (err) {
                        // Abaikan jika JSON file rusak
                    }
                };
                reader.readAsText(file);
            },

            syncTextarea(geometry) {
                const jsonStr = JSON.stringify(geometry, null, 2);
                const ta = document.getElementById('wilayah-geojson-input');
                if (ta) {
                    ta.value = jsonStr;
                    ta.dispatchEvent(new Event('input', { bubbles: true }));
                }
            },

            clearGeojson() {
                if (this.drawnItems) {
                    this.drawnItems.clearLayers();
                }
                const ta = document.getElementById('wilayah-geojson-input');
                if (ta) {
                    ta.value = '';
                    ta.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
        };

        window.addEventListener('sigap-wilayah-modal-opened', () => {
            setTimeout(() => window.SigapWilayahEditor.init(), 120);
        });

        window.SigapWilayahOverview = {
            map: null,
            features: @json($overviewFeatures),
            defaultLat: {{ (float) pengaturan('koordinat_lat', -7.150975) }},
            defaultLng: {{ (float) pengaturan('koordinat_lng', 110.140259) }},
            defaultZoom: {{ (int) pengaturan('zoom_default', 14) }},

            init() {
                const el = document.getElementById('wilayah-overview-map');
                if (!el || typeof L === 'undefined') return;

                if (this.map) {
                    this.map.remove();
                    this.map = null;
                }

                this.map = L.map(el).setView([this.defaultLat, this.defaultLng], this.defaultZoom);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 20,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(this.map);

                const group = new L.FeatureGroup().addTo(this.map);
                const palette = {
                    desa: { color: '#0F3D26', fillColor: '#1B5E3B', fillOpacity: 0.14 },
                    dusun: { color: '#1B5E3B', fillColor: '#2C7A52', fillOpacity: 0.22 },
                    rw: { color: '#0284C7', fillColor: '#38BDF8', fillOpacity: 0.22 },
                    rt: { color: '#3D9668', fillColor: '#A7C957', fillOpacity: 0.35 },
                };

                this.features.forEach((item) => {
                    if (!item?.geojson) return;
                    try {
                        const style = palette[item.tipe] || palette.rt;
                        const layer = L.geoJSON(item.geojson, { style: { ...style, weight: 2 } });
                        layer.eachLayer((sub) => {
                            const safeName = String(item.nama || '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                            const safeTipe = String(item.tipe || '').toUpperCase();
                            const safeKode = item.kode ? ' · ' + String(item.kode).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])) : '';
                            sub.bindTooltip(`[${safeTipe}] ${safeName}`, { sticky: true });
                            sub.bindPopup(`
                                <div style="min-width:140px">
                                    <strong>${safeName}</strong><br>
                                    <span style="font-size:11px;color:#4B5563">Tingkat: ${safeTipe}${safeKode}</span><br>
                                    <a href="${item.edit_url}" style="display:inline-block;margin-top:6px;color:#1B5E3B;font-weight:700;font-size:12px">Edit di Studio Peta &rarr;</a>
                                </div>
                            `);
                            group.addLayer(sub);
                        });
                    } catch (e) {}
                });

                if (group.getLayers().length > 0) {
                    this.map.fitBounds(group.getBounds(), { padding: [24, 24], maxZoom: 17 });
                }

                setTimeout(() => this.map && this.map.invalidateSize(), 200);
            },

            locateMe() {
                if (!navigator.geolocation || !this.map) return;
                navigator.geolocation.getCurrentPosition((pos) => {
                    const { latitude, longitude } = pos.coords;
                    this.map.flyTo([latitude, longitude], 17, { duration: 0.8 });
                    L.circleMarker([latitude, longitude], {
                        radius: 7,
                        color: '#FFFFFF',
                        weight: 2.5,
                        fillColor: '#10B981',
                        fillOpacity: 1
                    }).addTo(this.map).bindPopup('Lokasi GPS Anda saat ini').openPopup();
                });
            }
        };

        document.addEventListener('DOMContentLoaded', () => window.SigapWilayahOverview.init());
        document.addEventListener('livewire:navigated', () => {
            if (document.getElementById('wilayah-overview-map')) {
                window.SigapWilayahOverview.init();
            }
        });
    </script>
@endpush
