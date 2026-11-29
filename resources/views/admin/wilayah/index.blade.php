@extends('layouts.admin')

@section('title', 'Wilayah & GIS — Admin SIGAP')
@section('page-title', 'Wilayah & GIS')
@section('page-subtitle', 'Kelola hierarki Desa, Dusun, RW, RT beserta batas poligon GeoJSON')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" crossorigin="">
@endpush

@section('content')
    <div data-gsap="fade-up">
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
    </script>
@endpush
