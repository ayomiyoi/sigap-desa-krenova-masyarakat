@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Buat Laporan — SIGAP')
@section('page-title', 'Buat Laporan Masalah')
@section('page-subtitle', 'Laporkan masalah lingkungan ke RT / pengelola')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    <div class="max-w-5xl mx-auto" data-gsap="fade-up">
        {{-- Navigasi bagian mobile --}}
        <div class="lg:hidden sticky top-[76px] z-20 -mx-1 px-1 py-2 mb-3 bg-canvas/85 backdrop-blur-xl">
            <div class="flex gap-2 overflow-x-auto pb-0.5">
                @foreach ([['bagian-detail', '1. Detail', 'file-text'], ['bagian-foto', '2. Foto', 'camera'], ['bagian-lokasi', '3. Lokasi', 'map-pin'], ['bagian-kirim', 'Kirim', 'send']] as [$sectionId, $sectionLabel, $sectionIcon])
                    <button
                        type="button"
                        onclick="document.getElementById('{{ $sectionId }}')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                        class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/85 ring-1 ring-primary/[0.08] text-[11px] font-semibold text-ink-soft hover:text-primary hover:bg-primary-light/60 transition-colors cursor-pointer"
                    >
                        <i data-lucide="{{ $sectionIcon }}" class="w-3 h-3"></i>
                        {{ $sectionLabel }}
                    </button>
                @endforeach
            </div>
        </div>

        <x-card title="Formulir Laporan Masalah" subtitle="Lengkapi detail kejadian, titik lokasi pada peta, dan foto bukti">
            <form
                id="sigap-laporan-form"
                method="POST"
                action="{{ route('masyarakat.laporan.store') }}"
                enctype="multipart/form-data"
                class="space-y-5"
                x-data="{ submitting: false }"
                @submit="submitting = true"
            >
                @csrf

                <div id="bagian-detail" class="scroll-mt-36">
                    <x-input label="Judul Laporan" name="judul" :value="old('judul')" placeholder="Contoh: Jalan berlubang di depan balai RT" required />
                </div>

                <div>
                    <x-textarea label="Deskripsi" name="deskripsi" rows="4" :value="old('deskripsi')" maxlength="5000" placeholder="Jelaskan kondisi masalah, dampak, dan patokan lokasi agar mudah ditindaklanjuti..." required />
                    <div class="mt-1.5 flex justify-end">
                        <p id="sigap-deskripsi-count" class="text-[10.5px] text-ink-muted tabular-nums">0/5000</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-select label="Kategori Laporan" name="kategori_id" required>
                        <option value="">Pilih Kategori...</option>
                        @foreach ($kategoriList as $kategori)
                            <option value="{{ $kategori->id }}" @selected((string) old('kategori_id') === (string) $kategori->id)>{{ $kategori->nama }}</option>
                        @endforeach
                    </x-select>
                </div>

                {{-- FR-LAP-05: Unggah Bukti Foto (maks. 5, <= 5 MB, kompres otomatis di klien) --}}
                <div id="bagian-foto" class="scroll-mt-36 space-y-2.5">
                    <div class="flex flex-wrap items-end justify-between gap-2.5">
                        <label for="foto" class="block text-xs font-semibold text-ink">
                            Bukti Foto <span class="text-danger">*</span>
                            <span class="font-normal text-ink-soft">(minimal 1, maksimal 5 file, JPG/PNG, maks. 5 MB/file)</span>
                        </label>
                        <button
                            type="button"
                            id="sigap-btn-camera"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-primary-light/80 text-xs font-semibold text-primary ring-1 ring-primary/20 hover:bg-primary-light shadow-soft cursor-pointer transition-colors"
                        >
                            <i data-lucide="camera" class="w-3.5 h-3.5"></i>
                            <span>Ambil dari Kamera</span>
                        </button>
                    </div>

                    <div
                        id="sigap-foto-dropzone"
                        class="rounded-2xl border-2 border-dashed border-primary/20 bg-primary-softer/40 p-4 transition-all duration-200"
                    >
                        <div class="flex items-start gap-3">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-white text-primary ring-1 ring-primary/10 shrink-0">
                                <i data-lucide="image-plus" class="w-5 h-5"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-ink">Tarik &amp; lepas foto ke sini</p>
                                <p class="text-[11px] text-ink-soft">atau ketuk kolom di bawah untuk memilih dari galeri.</p>
                                <input
                                    id="foto"
                                    name="foto[]"
                                    type="file"
                                    multiple
                                    accept="image/jpeg,image/png"
                                    required
                                    class="mt-2.5 block w-full text-xs text-ink file:mr-3 file:rounded-full file:border-0 file:bg-primary-light/80 file:px-3.5 file:py-2 file:text-[11px] file:font-semibold file:text-primary hover:file:bg-primary-light"
                                />
                            </div>
                        </div>
                    </div>

                    <p id="sigap-foto-info" class="text-[11px] text-ink-soft"></p>
                    <div id="sigap-foto-preview" class="hidden grid grid-cols-2 sm:grid-cols-5 gap-2.5 pt-1"></div>

                    <p class="text-[11px] text-ink-soft leading-relaxed">
                        <i data-lucide="map-pin" class="inline w-3 h-3 -mt-0.5"></i>
                        Saat kamera aktif, GPS otomatis mendeteksi posisi RT Anda berdasarkan batas wilayah pada
                        <a href="{{ route('publik.peta') }}" target="_blank" rel="noopener" class="font-semibold text-primary hover:underline">Peta Desa</a>.
                    </p>

                    @error('foto')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                    @error('foto.*')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- FR-LAP-03: Peta Interaktif + GPS + Reverse Geocoding --}}
                <div id="bagian-lokasi" class="scroll-mt-36 space-y-3 p-4 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold text-ink">Titik Lokasi pada Peta <span class="text-danger">*</span></p>
                            <p class="text-[11px] text-ink-soft">Klik peta atau geser pin untuk menentukan lokasi tepat kejadian. Batas RT dari Peta Desa ditampilkan pada peta.</p>
                        </div>
                        <button
                            type="button"
                            id="sigap-btn-gps"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white text-xs font-semibold text-primary ring-1 ring-primary/20 hover:bg-primary-light/60 shadow-soft cursor-pointer transition-colors"
                        >
                            <i data-lucide="crosshair" class="w-3.5 h-3.5"></i>
                            <span>Gunakan Lokasi Saya</span>
                        </button>
                    </div>

                    <div id="sigap-gps-status" class="hidden text-[11px] font-medium text-ink-soft"></div>

                    {{-- isolate: cegah pane/kontrol Leaflet (z-index internal 400-1000) menimpa modal kamera & lightbox --}}
                    <div id="sigap-laporan-picker-map" class="isolate w-full h-56 rounded-2xl overflow-hidden ring-1 ring-primary/[0.12] bg-white"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input id="latitude" label="Latitude" name="latitude" type="number" step="any" :value="old('latitude', pengaturan('koordinat_lat', -7.150975))" required />
                        <x-input id="longitude" label="Longitude" name="longitude" type="number" step="any" :value="old('longitude', pengaturan('koordinat_lng', 110.140259))" required />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-select label="Wilayah RT Tujuan" name="rt_id" required>
                        <option value="">Pilih RT...</option>
                        @foreach ($rtList as $rt)
                            <option value="{{ $rt->id }}" @selected((string) $defaultRtId === (string) $rt->id)>{{ $rt->nama }}</option>
                        @endforeach
                    </x-select>
                    <x-input id="alamat_lokasi" label="Alamat Lokasi" name="alamat_lokasi" :value="old('alamat_lokasi')" placeholder="Otomatis terisi dari pin peta atau ketik manual" />
                </div>

                <div id="bagian-kirim" class="scroll-mt-36 flex flex-col sm:flex-row sm:justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                    <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md" class="w-full sm:w-auto">Batal</x-button>
                    <x-button type="submit" variant="primary" size="md" icon="send" class="w-full sm:w-auto" x-bind:disabled="submitting">
                        <span x-show="!submitting">Kirim Laporan</span>
                        <span x-show="submitting" x-cloak>Mengirim Laporan...</span>
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>

    {{-- Kamera Lapangan + Deteksi RT via GPS (referensi batas wilayah dari Peta Desa) --}}
    <div id="sigap-camera-modal" class="hidden fixed inset-0 z-[120] items-stretch sm:items-center justify-center bg-ink/70 backdrop-blur-sm p-0 sm:p-4" aria-hidden="true">
        <div class="w-full max-w-xl h-[100dvh] sm:h-auto max-h-none sm:max-h-[92dvh] overflow-y-auto overscroll-contain bg-white rounded-none sm:rounded-3xl shadow-lift ring-1 ring-primary/[0.08]">
            <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-primary/[0.06]">
                <div>
                    <h3 class="font-heading text-base font-bold tracking-tightest text-ink">Ambil Foto dari Kamera</h3>
                    <p class="text-[11px] text-ink-soft mt-0.5">GPS aktif selama kamera menyala untuk mendeteksi wilayah RT Anda.</p>
                </div>
                <button
                    type="button"
                    id="sigap-camera-close"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-softer text-ink-soft hover:text-danger hover:bg-danger/10 cursor-pointer transition-colors"
                    aria-label="Tutup kamera"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-4 sm:p-5 space-y-3">
                <div class="relative rounded-2xl overflow-hidden bg-ink aspect-[3/4] sm:aspect-[4/3] ring-1 ring-primary/10">
                    <video id="sigap-camera-video" autoplay playsinline muted class="w-full h-full object-cover"></video>

                    <div id="sigap-camera-gps-badge" class="hidden absolute left-3 right-3 bottom-3 items-start gap-2 rounded-xl bg-white/90 backdrop-blur-md px-3 py-2 text-[11px] text-ink shadow-lift ring-1 ring-primary/[0.08]">
                        <i data-lucide="map-pin" class="w-4 h-4 text-primary shrink-0 mt-0.5"></i>
                        <div class="min-w-0">
                            <p id="sigap-camera-gps-text" class="font-semibold leading-snug">Mendeteksi lokasi GPS...</p>
                            <p id="sigap-camera-gps-coord" class="text-ink-soft font-mono tabular-nums"></p>
                        </div>
                    </div>

                    <div id="sigap-camera-permission" class="hidden absolute inset-0 flex-col items-center justify-center gap-2 bg-ink/90 p-5 text-center">
                        <i data-lucide="camera-off" class="w-7 h-7 text-white/70"></i>
                        <p id="sigap-camera-permission-text" class="text-xs font-medium text-white/90 leading-relaxed">
                            Kamera belum dapat diakses. Izinkan akses kamera pada peramban Anda.
                        </p>
                    </div>
                </div>

                <p id="sigap-camera-status" class="hidden rounded-xl bg-warning/10 ring-1 ring-warning/25 px-3 py-2 text-[11px] font-medium text-ink"></p>

                <div class="flex items-center justify-between gap-2.5">
                    <button
                        type="button"
                        id="sigap-camera-switch"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white text-xs font-semibold text-ink ring-1 ring-primary/15 hover:bg-primary-softer cursor-pointer transition-colors"
                    >
                        <i data-lucide="switch-camera" class="w-3.5 h-3.5"></i>
                        <span>Balik Kamera</span>
                    </button>
                    <button
                        type="button"
                        id="sigap-camera-capture"
                        class="inline-flex flex-1 sm:flex-none items-center justify-center gap-1.5 px-5 py-2.5 rounded-full bg-gradient-to-r from-primary to-primary-mid text-xs font-semibold text-white shadow-button hover:from-primary-mid hover:to-primary-dark disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition-all"
                    >
                        <i data-lucide="camera" class="w-3.5 h-3.5"></i>
                        <span>Ambil Foto</span>
                    </button>
                </div>

                <p class="text-[11px] text-ink-soft leading-relaxed">
                    Foto hasil kamera otomatis dikompres dan ditambahkan ke Bukti Foto. Maksimal 5 foto per laporan.
                </p>
            </div>
        </div>
    </div>

    {{-- Lightbox pratinjau foto --}}
    <div id="sigap-foto-lightbox" class="hidden fixed inset-0 z-[130] items-center justify-center bg-ink/90 backdrop-blur-sm p-4" aria-hidden="true">
        <button
            type="button"
            id="sigap-foto-lightbox-close"
            class="absolute right-4 top-4 inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/15 text-white hover:bg-danger transition-colors cursor-pointer"
            aria-label="Tutup pratinjau foto"
        >
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
        <img id="sigap-foto-lightbox-img" alt="Pratinjau foto bukti" class="max-h-[85dvh] max-w-full rounded-2xl object-contain shadow-lift">
    </div>
@endsection

@push('scripts')
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        @php
            $petaLat = (float) pengaturan('koordinat_lat', -7.150975);
            $petaLng = (float) pengaturan('koordinat_lng', 110.140259);
            $oldLat = old('latitude');
            $oldLng = old('longitude');
            $hasCustomOldCoordinates = $oldLat !== null && $oldLng !== null
                && (abs((float) $oldLat - $petaLat) > 0.0000001 || abs((float) $oldLng - $petaLng) > 0.0000001);
        @endphp

        {{-- Batas wilayah RT dari Peta Desa, dipakai untuk mendeteksi RT berdasarkan GPS --}}
        var SIGAP_RT_AREAS = @json($rtGeoJson ?? []);

        if (!window.__sigapLaporanBound) {
            window.__sigapLaporanBound = true;
            document.addEventListener('DOMContentLoaded', () => initMasyarakatCreateLaporan());
            document.addEventListener('livewire:navigated', () => initMasyarakatCreateLaporan());
            document.addEventListener('livewire:navigating', () => {
                if (typeof window.__sigapStopCamera === 'function') window.__sigapStopCamera();
            });
        }

        // Halaman bisa dimuat lewat wire:navigate, saat DOMContentLoaded tidak lagi dipicu.
        if (document.readyState !== 'loading') {
            window.setTimeout(() => initMasyarakatCreateLaporan(), 0);
        }

        function initMasyarakatCreateLaporan() {
            initLaporanMapPicker();
            initLaporanFotoHelper();
            initLaporanDeskripsiCounter();
        }

        function initLaporanDeskripsiCounter() {
            const deskripsi = document.getElementById('deskripsi');
            const counter = document.getElementById('sigap-deskripsi-count');
            if (!deskripsi || !counter || deskripsi.dataset.counterBound) return;
            deskripsi.dataset.counterBound = '1';

            const max = Number(deskripsi.getAttribute('maxlength')) || 5000;
            const update = () => {
                const length = deskripsi.value.length;
                counter.textContent = `${length}/${max}`;
                counter.classList.toggle('text-danger', length >= max);
                counter.classList.toggle('text-ink-muted', length < max);
            };

            deskripsi.addEventListener('input', update);
            update();
        }

        /** Ray-casting: cek apakah [lng, lat] berada di dalam ring GeoJSON. */
        function sigapPointInRing(lng, lat, ring) {
            let inside = false;
            for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
                const xi = Number(ring[i][0]);
                const yi = Number(ring[i][1]);
                const xj = Number(ring[j][0]);
                const yj = Number(ring[j][1]);
                if (((yi > lat) !== (yj > lat)) && (lng < ((xj - xi) * (lat - yi)) / (yj - yi) + xi)) {
                    inside = !inside;
                }
            }
            return inside;
        }

        /** Normalisasi GeoJSON Polygon/MultiPolygon menjadi daftar polygon (array ring). */
        function sigapRtPolygons(geojson) {
            if (!geojson || typeof geojson !== 'object') return [];

            let geometry = geojson;
            if (geojson.type === 'Feature') geometry = geojson.geometry;
            if (geojson.type === 'FeatureCollection') {
                return (geojson.features || []).flatMap((feature) => sigapRtPolygons(feature?.geometry));
            }
            if (!geometry) return [];
            if (geometry.type === 'Polygon') return [geometry.coordinates];
            if (geometry.type === 'MultiPolygon') return geometry.coordinates;
            return [];
        }

        function sigapRingCenter(ring) {
            if (!ring || ring.length === 0) return null;
            let lng = 0;
            let lat = 0;
            ring.forEach((point) => {
                lng += Number(point[0]);
                lat += Number(point[1]);
            });
            return [lng / ring.length, lat / ring.length];
        }

        function sigapDistanceMeters(lat1, lng1, lat2, lng2) {
            const toRad = (deg) => (deg * Math.PI) / 180;
            const earth = 6371000;
            const dLat = toRad(lat2 - lat1);
            const dLng = toRad(lng2 - lng1);
            const a = Math.sin(dLat / 2) ** 2
                + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
            return earth * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        /** Deteksi RT dari koordinat GPS memakai batas wilayah Peta Desa. */
        function sigapDetectRt(lat, lng) {
            let nearest = null;
            let nearestDistance = Infinity;

            for (const area of SIGAP_RT_AREAS || []) {
                const polygons = sigapRtPolygons(area.geojson);
                let contains = false;
                let minDistance = Infinity;

                for (const polygon of polygons) {
                    if (!polygon || polygon.length === 0) continue;
                    const outer = polygon[0];
                    const holes = polygon.slice(1);

                    if (
                        sigapPointInRing(lng, lat, outer)
                        && !holes.some((hole) => sigapPointInRing(lng, lat, hole))
                    ) {
                        contains = true;
                    }

                    const center = sigapRingCenter(outer);
                    if (center) {
                        const distance = sigapDistanceMeters(lat, lng, center[1], center[0]);
                        if (distance < minDistance) minDistance = distance;
                    }
                }

                if (contains) {
                    return { area, exact: true, distance: 0 };
                }

                if (minDistance < nearestDistance) {
                    nearestDistance = minDistance;
                    nearest = area;
                }
            }

            if (nearest && nearestDistance <= 500) {
                return { area: nearest, exact: false, distance: nearestDistance };
            }

            return null;
        }

        function initLaporanMapPicker() {
            const container = document.getElementById('sigap-laporan-picker-map');
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const alamatInput = document.getElementById('alamat_lokasi');
            const gpsBtn = document.getElementById('sigap-btn-gps');
            const gpsStatus = document.getElementById('sigap-gps-status');
            const rtSelect = document.getElementById('rt_id');

            if (!container || !latInput || !lngInput || typeof L === 'undefined') return;
            if (container._leafletMap) return;

            const defaultLat = parseFloat(latInput.value) || {{ (float) pengaturan('koordinat_lat', -7.150975) }};
            const defaultLng = parseFloat(lngInput.value) || {{ (float) pengaturan('koordinat_lng', 110.140259) }};
            const defaultZoom = {{ (int) pengaturan('zoom_default', 15) }};

            const map = L.map(container).setView([defaultLat, defaultLng], defaultZoom);
            container._leafletMap = map;

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);
            const accuracyCircle = L.circle([defaultLat, defaultLng], {
                radius: 0,
                color: '#2563EB',
                weight: 1.5,
                fillColor: '#2563EB',
                fillOpacity: 0.08,
                interactive: false,
            });

            let userMovedPin = false;
            let lastGeocodeKey = '';
            let lastGeocodeAt = 0;

            // FR-11 — Tampilkan batas wilayah RT dari data Peta Desa pada peta formulir.
            const RT_BASE_STYLE = {
                color: '#1B5E3B', weight: 1.2, opacity: 0.32,
                fillColor: '#1B5E3B', fillOpacity: 0.04, dashArray: '4 5', interactive: false,
            };
            const RT_ACTIVE_STYLE = {
                color: '#1B5E3B', weight: 2.5, opacity: 0.9,
                fillColor: '#2E7D32', fillOpacity: 0.12, dashArray: null, interactive: false,
            };
            const rtAreaLayers = new Map();

            (SIGAP_RT_AREAS || []).forEach((area) => {
                if (!area || !area.geojson) return;
                const layer = L.geoJSON(area.geojson, {
                    style: RT_BASE_STYLE,
                    interactive: false,
                }).addTo(map);
                rtAreaLayers.set(String(area.id), { area, layer });
            });

            const highlightRtArea = (id, fit = false) => {
                rtAreaLayers.forEach(({ layer }) => layer.setStyle(RT_BASE_STYLE));
                const entry = rtAreaLayers.get(String(id ?? ''));
                if (!entry) return;

                entry.layer.setStyle(RT_ACTIVE_STYLE);
                entry.layer.bringToFront();

                if (fit) {
                    map.fitBounds(entry.layer.getBounds(), { padding: [24, 24], maxZoom: 16 });
                }
            };

            const pointInsideArea = (area, lat, lng) => {
                return sigapRtPolygons(area.geojson).some((polygon) => {
                    if (!polygon || polygon.length === 0) return false;
                    return sigapPointInRing(lng, lat, polygon[0])
                        && !polygon.slice(1).some((hole) => sigapPointInRing(lng, lat, hole));
                });
            };

            const evaluateRtWarning = (lat, lng) => {
                const entry = rtAreaLayers.get(String(rtSelect?.value ?? ''));
                if (!entry) return true;

                if (!pointInsideArea(entry.area, lat, lng)) {
                    showStatus(
                        `Peringatan: titik lokasi berada di luar batas ${entry.area.nama}. Geser pin ke dalam wilayah atau pilih RT lain.`,
                        'warning'
                    );
                    return false;
                }

                return true;
            };

            const autoDetectRtFromPoint = (lat, lng) => {
                if (!rtSelect || rtSelect.dataset.manual === '1') return;
                const detection = sigapDetectRt(lat, lng);
                if (!detection) return;
                rtSelect.value = String(detection.area.id);
                highlightRtArea(detection.area.id, false);
            };

            const showStatus = (msg, tone = 'info') => {
                if (!gpsStatus) return;
                gpsStatus.textContent = msg;
                gpsStatus.classList.remove('hidden', 'text-ink-soft', 'text-danger');
                gpsStatus.classList.add(tone === 'warning' ? 'text-danger' : 'text-ink-soft');
            };

            const reverseGeocode = async (lat, lng) => {
                if (!alamatInput) return;
                const key = `${Number(lat).toFixed(5)},${Number(lng).toFixed(5)}`;
                const now = Date.now();
                if (key === lastGeocodeKey || now - lastGeocodeAt < 8000) return;
                lastGeocodeKey = key;
                lastGeocodeAt = now;
                try {
                    const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data && data.display_name && !alamatInput.dataset.userEdited) {
                        alamatInput.value = data.display_name.slice(0, 255);
                    }
                } catch (_) {
                    // Abaikan bila offline atau layanan reverse geocoding tidak terjangkau
                }
            };

            const updatePosition = (lat, lng, options = {}) => {
                const shouldCenter = options.center === true;
                const fixedLat = Number(lat).toFixed(7);
                const fixedLng = Number(lng).toFixed(7);
                latInput.value = fixedLat;
                lngInput.value = fixedLng;
                marker.setLatLng([lat, lng]);

                if (shouldCenter) {
                    map.setView([lat, lng], Math.max(map.getZoom(), 17));
                }

                if (Number.isFinite(options.accuracy) && options.accuracy > 0) {
                    accuracyCircle.setLatLng([lat, lng]).setRadius(options.accuracy);
                    if (!map.hasLayer(accuracyCircle)) accuracyCircle.addTo(map);
                }

                autoDetectRtFromPoint(lat, lng);
                evaluateRtWarning(lat, lng);
                reverseGeocode(fixedLat, fixedLng);
            };

            const applyDetectedRt = (detection) => {
                if (!rtSelect || !detection) return;
                if (rtSelect.dataset.manual === '1') return;
                rtSelect.value = String(detection.area.id);
            };

            if (rtSelect) {
                rtSelect.addEventListener('change', () => {
                    rtSelect.dataset.manual = '1';
                    highlightRtArea(rtSelect.value, true);

                    const lat = parseFloat(latInput.value);
                    const lng = parseFloat(lngInput.value);
                    if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                        evaluateRtWarning(lat, lng);
                    }
                });
            }

            if (alamatInput) {
                alamatInput.addEventListener('input', () => {
                    alamatInput.dataset.userEdited = alamatInput.value.trim() !== '' ? '1' : '';
                });
            }

            marker.on('dragend', (event) => {
                userMovedPin = true;
                const pos = event.target.getLatLng();
                updatePosition(pos.lat, pos.lng, { center: false });
            });

            map.on('click', (event) => {
                userMovedPin = true;
                updatePosition(event.latlng.lat, event.latlng.lng, { center: false });
            });

            const syncFromInputs = () => {
                const lat = parseFloat(latInput.value);
                const lng = parseFloat(lngInput.value);
                if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                    userMovedPin = true;
                    marker.setLatLng([lat, lng]);
                    map.panTo([lat, lng]);
                }
            };

            latInput.addEventListener('change', syncFromInputs);
            lngInput.addEventListener('change', syncFromInputs);

            const applyGpsPosition = (coords, options = {}) => {
                const latitude = coords.latitude;
                const longitude = coords.longitude;
                const accuracy = coords.accuracy;

                if (!userMovedPin || options.force === true) {
                    updatePosition(latitude, longitude, {
                        center: options.center === true,
                        accuracy,
                    });
                }

                const detection = sigapDetectRt(latitude, longitude);
                const accuracyText = Number.isFinite(accuracy) ? ` · akurasi ±${Math.round(accuracy)} m` : '';

                if (detection) {
                    applyDetectedRt(detection);
                    showStatus(
                        `Peta tersinkron dengan lokasi Anda: ${detection.area.nama}`
                        + (detection.exact ? '' : ' (wilayah terdekat)')
                        + accuracyText + '.'
                    );
                } else {
                    showStatus(`Lokasi GPS ditemukan${accuracyText}, namun belum masuk batas RT mana pun. Silakan pilih RT tujuan manual.`);
                }

                if (!userMovedPin || options.force === true) {
                    evaluateRtWarning(latitude, longitude);
                }

                return detection;
            };

            const locate = (options = {}) => {
                if (!navigator.geolocation) {
                    showStatus('Peramban tidak mendukung GPS. Silakan klik peta atau geser pin secara manual.');
                    return;
                }

                showStatus('Menyinkronkan peta dengan lokasi GPS Anda saat ini...');
                navigator.geolocation.getCurrentPosition(
                    (position) => applyGpsPosition(position.coords, { center: true, force: options.force === true }),
                    (error) => {
                        const message = error && error.code === 1
                            ? 'Izin lokasi ditolak. Aktifkan izin lokasi peramban, atau klik peta dan geser pin secara manual.'
                            : 'Lokasi GPS gagal diambil. Silakan klik peta atau geser pin secara manual.';
                        showStatus(message);
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                );
            };

            if (gpsBtn && !gpsBtn.dataset.bound) {
                gpsBtn.dataset.bound = '1';
                gpsBtn.addEventListener('click', () => locate({ force: true }));
            }

            window.__sigapLaporanMapApi = {
                updatePosition,
                applyGpsPosition,
                detectRt: sigapDetectRt,
                showStatus,
                // Dipakai setelah modal kamera ditutup agar ukuran peta (viewport berubah) disegarkan.
                invalidateSize: () => map.invalidateSize(),
            };

            if (rtSelect?.value) {
                highlightRtArea(rtSelect.value, false);
            }

            const hasCustomOldCoordinates = {{ $hasCustomOldCoordinates ? 'true' : 'false' }};
            if (!hasCustomOldCoordinates) {
                window.setTimeout(() => locate({ force: false }), 350);
            }
        }

        function initLaporanFotoHelper() {
            const input = document.getElementById('foto');
            const preview = document.getElementById('sigap-foto-preview');
            const info = document.getElementById('sigap-foto-info');
            if (!input || input.dataset.bound) return;
            input.dataset.bound = '1';

            let cameraFiles = [];
            let pickerFiles = [];

            const compressImage = (file) => new Promise((resolve) => {
                if (!file.type.startsWith('image/') || file.size <= 1024 * 1024) {
                    resolve(file);
                    return;
                }
                const img = new Image();
                const objectUrl = URL.createObjectURL(file);
                img.onload = () => {
                    URL.revokeObjectURL(objectUrl);
                    const maxDim = 1600;
                    let { width, height } = img;
                    if (width > maxDim || height > maxDim) {
                        const scale = Math.min(maxDim / width, maxDim / height);
                        width = Math.round(width * scale);
                        height = Math.round(height * scale);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        resolve(file);
                        return;
                    }
                    ctx.drawImage(img, 0, 0, width, height);
                    canvas.toBlob((blob) => {
                        if (!blob || blob.size >= file.size) {
                            resolve(file);
                            return;
                        }
                        const outName = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                        resolve(new File([blob], outName, { type: 'image/jpeg', lastModified: Date.now() }));
                    }, 'image/jpeg', 0.82);
                };
                img.onerror = () => {
                    URL.revokeObjectURL(objectUrl);
                    resolve(file);
                };
                img.src = objectUrl;
            });

            const combinedFiles = () => [...cameraFiles, ...pickerFiles].slice(0, 5);

            const lightbox = document.getElementById('sigap-foto-lightbox');
            const lightboxImg = document.getElementById('sigap-foto-lightbox-img');
            const lightboxClose = document.getElementById('sigap-foto-lightbox-close');
            let lightboxUrl = null;

            const openLightbox = (file) => {
                if (!lightbox || !lightboxImg) return;
                if (lightboxUrl) URL.revokeObjectURL(lightboxUrl);
                lightboxUrl = URL.createObjectURL(file);
                lightboxImg.src = lightboxUrl;
                lightbox.classList.remove('hidden');
                lightbox.classList.add('flex');
                lightbox.setAttribute('aria-hidden', 'false');
            };

            const closeLightbox = () => {
                if (!lightbox) return;
                lightbox.classList.add('hidden');
                lightbox.classList.remove('flex');
                lightbox.setAttribute('aria-hidden', 'true');
                if (lightboxUrl) {
                    URL.revokeObjectURL(lightboxUrl);
                    lightboxUrl = null;
                }
                if (lightboxImg) lightboxImg.removeAttribute('src');
            };

            if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
            if (lightbox) {
                lightbox.addEventListener('click', (event) => {
                    if (event.target === lightbox) closeLightbox();
                });
            }
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && lightbox && !lightbox.classList.contains('hidden')) {
                    closeLightbox();
                }
            });

            const renderPreview = () => {
                const files = combinedFiles();
                if (!preview) return;
                preview.innerHTML = '';
                preview.classList.toggle('hidden', files.length === 0);

                files.forEach((file, index) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'relative group';

                    const url = URL.createObjectURL(file);
                    const img = document.createElement('img');
                    img.src = url;
                    img.alt = file.name;
                    img.title = 'Klik untuk memperbesar';
                    img.className = 'w-full h-24 object-cover rounded-xl ring-1 ring-primary/[0.12] cursor-zoom-in transition-transform duration-200 hover:scale-[1.02]';
                    img.onload = () => URL.revokeObjectURL(url);
                    img.addEventListener('click', () => openLightbox(file));

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.setAttribute('aria-label', 'Hapus foto');
                    removeBtn.className = 'absolute top-1.5 right-1.5 inline-flex items-center justify-center w-6 h-6 rounded-full bg-ink/70 text-white hover:bg-danger transition-colors cursor-pointer';
                    removeBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" class="w-3 h-3"><path d="M18 6 6 18M6 6l12 12"/></svg>';
                    removeBtn.addEventListener('click', () => {
                        if (index < cameraFiles.length) {
                            cameraFiles.splice(index, 1);
                        } else {
                            pickerFiles.splice(index - cameraFiles.length, 1);
                        }
                        syncFiles();
                    });

                    wrapper.appendChild(img);
                    wrapper.appendChild(removeBtn);
                    preview.appendChild(wrapper);
                });

                if (info) {
                    if (files.length === 0) {
                        info.textContent = '';
                    } else {
                        const totalKb = Math.round(files.reduce((acc, file) => acc + file.size, 0) / 1024);
                        info.textContent = `${files.length} dari 5 foto siap diunggah (total ${totalKb} KB).`;
                    }
                }
            };

            const syncFiles = () => {
                const files = combinedFiles();
                if (typeof DataTransfer !== 'undefined') {
                    const dt = new DataTransfer();
                    files.forEach((file) => dt.items.add(file));
                    input.files = dt.files;
                }
                renderPreview();
            };

            input.addEventListener('change', async () => {
                const selected = Array.from(input.files || []);
                if (selected.length === 0) return;

                const slots = Math.max(0, 5 - cameraFiles.length);
                const accepted = selected.slice(0, slots);
                pickerFiles = await Promise.all(accepted.map(compressImage));

                if (selected.length > slots && info) {
                    info.textContent = `Maksimal 5 foto. Hanya ${accepted.length} foto dari galeri yang ditambahkan.`;
                }

                syncFiles();
            });

            const dropzone = document.getElementById('sigap-foto-dropzone');
            if (dropzone && !dropzone.dataset.bound) {
                dropzone.dataset.bound = '1';
                let dragDepth = 0;

                const setDragActive = (active) => {
                    dropzone.classList.toggle('border-primary/50', active);
                    dropzone.classList.toggle('bg-primary-light/30', active);
                    dropzone.classList.toggle('scale-[1.01]', active);
                };

                ['dragenter', 'dragover'].forEach((eventName) => {
                    dropzone.addEventListener(eventName, (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        if (eventName === 'dragenter') dragDepth += 1;
                        setDragActive(true);
                    });
                });

                ['dragleave', 'dragend'].forEach((eventName) => {
                    dropzone.addEventListener(eventName, (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        dragDepth = Math.max(0, dragDepth - 1);
                        if (dragDepth === 0) setDragActive(false);
                    });
                });

                dropzone.addEventListener('drop', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    dragDepth = 0;
                    setDragActive(false);

                    if (combinedFiles().length >= 5) {
                        if (info) info.textContent = 'Maksimal 5 foto per laporan. Hapus salah satu foto terlebih dahulu.';
                        return;
                    }

                    const dropped = Array.from(event.dataTransfer?.files || []).filter(
                        (file) => file.type === 'image/jpeg' || file.type === 'image/png'
                    );

                    if (dropped.length === 0) {
                        if (info) info.textContent = 'Hanya file JPG atau PNG yang dapat diunggah.';
                        return;
                    }

                    const slots = Math.max(0, 5 - cameraFiles.length);
                    const merged = [...pickerFiles, ...dropped].slice(0, slots);

                    try {
                        const transfer = new DataTransfer();
                        merged.forEach((file) => transfer.items.add(file));
                        input.files = transfer.files;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    } catch (_) {
                        if (info) info.textContent = 'Peramban tidak mendukung unggah lewat tarik & lepas. Gunakan tombol pilih file.';
                    }
                });
            }

            const modal = document.getElementById('sigap-camera-modal');
            const video = document.getElementById('sigap-camera-video');
            const openBtn = document.getElementById('sigap-btn-camera');
            const closeBtn = document.getElementById('sigap-camera-close');
            const captureBtn = document.getElementById('sigap-camera-capture');
            const switchBtn = document.getElementById('sigap-camera-switch');
            const permissionBox = document.getElementById('sigap-camera-permission');
            const permissionText = document.getElementById('sigap-camera-permission-text');
            const cameraStatus = document.getElementById('sigap-camera-status');
            const gpsBadge = document.getElementById('sigap-camera-gps-badge');
            const gpsText = document.getElementById('sigap-camera-gps-text');
            const gpsCoord = document.getElementById('sigap-camera-gps-coord');

            let stream = null;
            let watchId = null;
            let facingMode = 'environment';

            const showCameraStatus = (message, isError = false) => {
                if (!cameraStatus) return;
                cameraStatus.textContent = message;
                cameraStatus.classList.remove('hidden', 'bg-warning/10', 'ring-warning/25', 'bg-danger/10', 'ring-danger/25');
                cameraStatus.classList.add(...(isError ? ['bg-danger/10', 'ring-danger/25'] : ['bg-warning/10', 'ring-warning/25']));
            };

            const hideCameraStatus = () => {
                if (cameraStatus) cameraStatus.classList.add('hidden');
            };

            const showPermission = (message) => {
                if (permissionBox) {
                    permissionBox.classList.remove('hidden');
                    permissionBox.classList.add('flex');
                }
                if (permissionText && message) permissionText.textContent = message;
            };

            const hidePermission = () => {
                if (permissionBox) {
                    permissionBox.classList.add('hidden');
                    permissionBox.classList.remove('flex');
                }
            };

            const stopStream = () => {
                if (stream) {
                    stream.getTracks().forEach((track) => track.stop());
                    stream = null;
                }
                if (video) video.srcObject = null;
            };

            const stopGpsWatch = () => {
                if (watchId !== null && navigator.geolocation) {
                    navigator.geolocation.clearWatch(watchId);
                }
                watchId = null;
            };

            const updateGpsBadge = (message, coordinate = '') => {
                if (gpsText) gpsText.textContent = message;
                if (gpsCoord) gpsCoord.textContent = coordinate;
                if (gpsBadge) {
                    gpsBadge.classList.remove('hidden');
                    gpsBadge.classList.add('flex');
                }
            };

            const startGpsWatch = () => {
                if (!navigator.geolocation) {
                    updateGpsBadge('Peramban tidak mendukung GPS.');
                    return;
                }

                updateGpsBadge('Mendeteksi lokasi GPS dan wilayah RT Anda...');
                stopGpsWatch();

                watchId = navigator.geolocation.watchPosition(
                    (position) => {
                        const latitude = position.coords.latitude;
                        const longitude = position.coords.longitude;
                        const accuracy = position.coords.accuracy;
                        const detection = sigapDetectRt(latitude, longitude);
                        const accuracyText = Number.isFinite(accuracy) ? `±${Math.round(accuracy)} m` : '';

                        if (detection) {
                            updateGpsBadge(
                                `Anda terdeteksi di ${detection.area.nama}` + (detection.exact ? '' : ' (wilayah terdekat)'),
                                `${latitude.toFixed(6)}, ${longitude.toFixed(6)}${accuracyText ? ' · ' + accuracyText : ''}`
                            );

                            const rtSelect = document.getElementById('rt_id');
                            if (rtSelect && rtSelect.dataset.manual !== '1') {
                                rtSelect.value = String(detection.area.id);
                            }

                            if (window.__sigapLaporanMapApi) {
                                // force: false — jangan geser pin yang sudah dipilih manual ketika kamera dibuka;
                                // GPS di sini hanya untuk mendeteksi wilayah RT.
                                window.__sigapLaporanMapApi.applyGpsPosition(
                                    { latitude, longitude, accuracy },
                                    { force: false, center: false }
                                );
                            }
                        } else {
                            updateGpsBadge(
                                'Lokasi GPS aktif, tetapi belum masuk batas RT mana pun.',
                                `${latitude.toFixed(6)}, ${longitude.toFixed(6)}${accuracyText ? ' · ' + accuracyText : ''}`
                            );
                        }
                    },
                    (error) => {
                        updateGpsBadge(
                            error && error.code === 1
                                ? 'Izin lokasi ditolak. Aktifkan izin lokasi agar RT terdeteksi otomatis.'
                                : 'GPS tidak aktif. Pastikan lokasi perangkat menyala.'
                        );
                    },
                    { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 }
                );
            };

            const startCamera = async () => {
                hidePermission();
                hideCameraStatus();
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    showPermission('Peramban ini tidak mendukung akses kamera. Gunakan tombol pilih file untuk mengunggah foto.');
                    if (captureBtn) captureBtn.disabled = true;
                    return;
                }

                stopStream();
                if (captureBtn) captureBtn.disabled = true;

                try {
                    stream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: { ideal: facingMode },
                            width: { ideal: 1920 },
                            height: { ideal: 1080 },
                        },
                        audio: false,
                    });

                    if (video) {
                        video.srcObject = stream;
                        await video.play().catch(() => {});
                    }
                    if (captureBtn) captureBtn.disabled = false;
                } catch (error) {
                    const denied = error && (error.name === 'NotAllowedError' || error.name === 'SecurityError');
                    showPermission(
                        denied
                            ? 'Izin kamera ditolak. Aktifkan izin kamera pada peramban, lalu buka kembali kamera.'
                            : 'Kamera tidak dapat diakses. Pastikan kamera tidak sedang dipakai aplikasi lain.'
                    );
                }
            };

            const stopCamera = () => {
                stopStream();
                stopGpsWatch();
            };

            const openCamera = () => {
                if (!modal) return;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
                if (gpsBadge) {
                    gpsBadge.classList.add('hidden');
                    gpsBadge.classList.remove('flex');
                }
                startCamera();
                startGpsWatch();
            };

            const closeCamera = () => {
                stopCamera();
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.setAttribute('aria-hidden', 'true');
                // Viewport mobile berubah saat kamera aktif; segarkan peta agar tile tidak terpotong.
                window.setTimeout(() => {
                    if (window.__sigapLaporanMapApi) window.__sigapLaporanMapApi.invalidateSize();
                }, 250);
            };

            const capturePhoto = () => {
                if (!video || !video.videoWidth) {
                    showCameraStatus('Kamera belum siap. Tunggu sebentar lalu coba lagi.', true);
                    return;
                }
                if (combinedFiles().length >= 5) {
                    showCameraStatus('Maksimal 5 foto per laporan. Hapus salah satu foto terlebih dahulu.', true);
                    return;
                }

                const maxDim = 1600;
                let width = video.videoWidth;
                let height = video.videoHeight;
                if (width > maxDim || height > maxDim) {
                    const scale = Math.min(maxDim / width, maxDim / height);
                    width = Math.round(width * scale);
                    height = Math.round(height * scale);
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                if (!ctx) {
                    showCameraStatus('Gagal memproses foto dari kamera.', true);
                    return;
                }
                ctx.drawImage(video, 0, 0, width, height);

                canvas.toBlob((blob) => {
                    if (!blob) {
                        showCameraStatus('Gagal menyimpan foto dari kamera.', true);
                        return;
                    }
                    const file = new File([blob], `kamera-${Date.now()}.jpg`, {
                        type: 'image/jpeg',
                        lastModified: Date.now(),
                    });
                    cameraFiles.push(file);
                    syncFiles();
                    showCameraStatus(`Foto berhasil diambil. ${combinedFiles().length} dari 5 foto siap diunggah.`);
                }, 'image/jpeg', 0.85);
            };

            if (openBtn) openBtn.addEventListener('click', openCamera);
            if (closeBtn) closeBtn.addEventListener('click', closeCamera);
            if (captureBtn) captureBtn.addEventListener('click', capturePhoto);
            if (switchBtn) {
                switchBtn.addEventListener('click', () => {
                    facingMode = facingMode === 'environment' ? 'user' : 'environment';
                    startCamera();
                });
            }
            if (modal) {
                modal.addEventListener('click', (event) => {
                    if (event.target === modal) closeCamera();
                });
            }
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeCamera();
                }
            });

            window.__sigapStopCamera = closeCamera;

            if (preview) {
                preview.addEventListener('click', (event) => event.stopPropagation());
            }
        }
    </script>
@endpush
