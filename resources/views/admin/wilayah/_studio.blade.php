@php
    $isEdit = isset($wilayah);
    $formAction = $isEdit ? route('admin.wilayah.update', $wilayah) : route('admin.wilayah.store');
    $currentTipe = old('tipe', $isEdit ? $wilayah->tipe : 'rt');
    $currentParent = old('parent_id', $isEdit ? $wilayah->parent_id : '');
    $currentNama = old('nama', $isEdit ? $wilayah->nama : '');
    $currentKode = old('kode', $isEdit ? $wilayah->kode : '');
    $geojsonText = old('geojson', ($isEdit && $wilayah->geojson) ? json_encode($wilayah->geojson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '');

    $studioConfig = [
        'mode' => $isEdit ? 'edit' : 'create',
        'defaultLat' => $mapConfig['lat'],
        'defaultLng' => $mapConfig['lng'],
        'defaultZoom' => $mapConfig['zoom'],
        'existingWilayah' => $existingWilayah,
        'templateUrl' => route('admin.wilayah.template-resmi'),
        'parseShapefileUrl' => route('admin.wilayah.parse-shapefile'),
        'csrfToken' => csrf_token(),
        'autoLocateOnOpen' => ! $isEdit && blank($geojsonText),
    ];
@endphp

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" crossorigin="">
    <style>
        .wilayah-label-tooltip {
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(27, 94, 59, 0.25);
            color: #133B25;
            font-weight: 700;
            font-size: 11px;
            border-radius: 9999px;
            padding: 2px 8px;
            box-shadow: 0 2px 8px rgba(15, 61, 38, 0.12);
        }
        .leaflet-container {
            font-family: inherit;
        }
    </style>
@endpush

<div class="space-y-5" data-gsap="fade-up">
    {{-- Top Studio Header Bar --}}
    <div class="rounded-[22px] bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.wilayah.index')" variant="outline" size="sm" icon="arrow-left">
                Kembali ke Daftar
            </x-button>

            <div class="h-6 w-px bg-primary/10 hidden sm:block"></div>

            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-primary-light text-primary text-[11px] font-bold">
                        <i data-lucide="map" class="w-3 h-3"></i>
                        Studio Peta Wilayah
                    </span>
                    <span class="text-xs text-ink-muted">{{ $isEdit ? 'Mode Ubah Batas & Label' : 'Mode Tambah Wilayah Baru' }}</span>
                </div>
                <p class="text-xs text-ink-soft mt-1">
                    Aktifkan GPS untuk zoom langsung ke lokasi Anda, pilih poligon dari Template Resmi / Shapefile RT &amp; RW lalu beri label, atau titik sendiri di peta.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div id="gps-status-pill" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-primary-softer ring-1 ring-primary/15 text-xs font-medium text-ink">
                <span id="gps-status-dot" class="w-2 h-2 rounded-full bg-ink-muted"></span>
                <span id="gps-status-text">GPS siap diaktifkan</span>
            </div>

            <button
                type="button"
                id="btn-locate-gps"
                onclick="window.SigapWilayahStudio?.locateGps(true)"
                class="inline-flex items-center gap-2 h-9 px-4 rounded-full bg-gradient-to-b from-primary-mid to-primary-dark text-white text-xs font-semibold shadow-green hover:opacity-95 transition cursor-pointer"
            >
                <i data-lucide="locate-fixed" class="w-3.5 h-3.5"></i>
                Zoom ke GPS Saya
            </button>
        </div>
    </div>

    {{-- Main 12-Col Studio Workspace --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        {{-- Kolom Kiri (8/12): Peta Besar Interaktif --}}
        <div class="xl:col-span-8 rounded-[22px] bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft overflow-hidden">
            {{-- Toolbar Kontrol Peta --}}
            <div class="px-4 sm:px-5 py-3.5 border-b border-primary/[0.06] bg-primary-softer/60 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        id="btn-draw-polygon"
                        onclick="window.SigapWilayahStudio?.startManualDraw()"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full bg-primary text-white text-xs font-semibold shadow-soft hover:bg-primary-mid transition cursor-pointer"
                    >
                        <i data-lucide="pen-tool" class="w-3.5 h-3.5"></i>
                        Titik Wilayah Sendiri
                    </button>

                    <button
                        type="button"
                        id="btn-edit-vertices"
                        onclick="window.SigapWilayahStudio?.toggleEditVertices()"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full bg-white text-ink ring-1 ring-primary/15 text-xs font-semibold hover:bg-primary-light/50 transition cursor-pointer"
                    >
                        <i data-lucide="move" class="w-3.5 h-3.5 text-primary"></i>
                        <span id="btn-edit-vertices-label">Ubah Titik Poligon</span>
                    </button>

                    <button
                        type="button"
                        onclick="window.SigapWilayahStudio?.clearActiveGeometry()"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full bg-danger/10 text-danger text-xs font-semibold hover:bg-danger/20 transition cursor-pointer"
                    >
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        Bersihkan Poligon
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label class="inline-flex items-center gap-1.5 text-xs text-ink-soft cursor-pointer select-none px-2">
                        <input
                            type="checkbox"
                            id="toggle-auto-gps"
                            @checked(! $isEdit && blank($geojsonText))
                            class="rounded border-primary/30 text-primary focus:ring-primary/30"
                        >
                        <span>Auto-zoom GPS saat buka</span>
                    </label>

                    <div class="inline-flex rounded-full bg-white ring-1 ring-primary/15 p-0.5 shadow-soft">
                        <button
                            type="button"
                            id="basemap-osm"
                            onclick="window.SigapWilayahStudio?.setBasemap('osm')"
                            class="px-3 py-1 rounded-full text-xs font-semibold bg-primary text-white transition cursor-pointer"
                        >
                            Peta Jalan
                        </button>
                        <button
                            type="button"
                            id="basemap-sat"
                            onclick="window.SigapWilayahStudio?.setBasemap('satellite')"
                            class="px-3 py-1 rounded-full text-xs font-semibold text-ink-soft hover:text-ink transition cursor-pointer"
                        >
                            Satelit
                        </button>
                    </div>
                </div>
            </div>

            {{-- Kanvas Peta Besar --}}
            <div class="relative">
                <div id="wilayah-studio-map" class="w-full h-[520px] sm:h-[600px] xl:h-[680px] bg-primary-softer"></div>

                {{-- Panduan Melayang Singkat --}}
                <div id="studio-map-hint" class="hidden sm:flex items-center gap-2 absolute bottom-4 left-4 z-[500] max-w-md px-3.5 py-2 rounded-2xl bg-white/90 backdrop-blur-md ring-1 ring-primary/15 shadow-soft text-xs text-ink">
                    <i data-lucide="mouse-pointer-click" class="w-4 h-4 text-primary shrink-0"></i>
                    <span id="studio-map-hint-text">Klik <strong>Titik Wilayah Sendiri</strong> untuk menggambar batas manual, atau muat <strong>Shapefile / Template RT-RW</strong> lalu klik bidang poligonnya.</span>
                </div>
            </div>

            {{-- Strip Telemetri & Legenda --}}
            <div class="px-4 sm:px-5 py-3 border-t border-primary/[0.06] bg-white/70 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div id="geometry-telemetry" class="font-medium text-ink-soft">
                    Belum ada poligon batas dipilih.
                </div>

                <div class="flex flex-wrap items-center gap-4 text-[11px] text-ink-soft">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-secondary/60 border-2 border-primary"></span>
                        Wilayah Dipilih
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-sky-500/25 border-2 border-sky-600"></span>
                        Bidang Shapefile / Template
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-slate-400/20 border border-dashed border-slate-500"></span>
                        Wilayah Tersimpan Lain
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-emerald-200"></span>
                        Titik GPS Anda
                    </span>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (4/12): Impor Shapefile / Template + Form Label & Simpan --}}
        <div class="xl:col-span-4 space-y-5">
            {{-- Panel 1: Template Resmi & Shapefile Batas Administrasi RT/RW --}}
            <div class="rounded-[22px] bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft p-5 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary/35 text-primary-dark text-[10.5px] font-bold uppercase tracking-wider">
                            Batas Resmi RT &amp; RW
                        </span>
                        <h3 class="font-heading font-bold text-base text-ink mt-1.5">Template &amp; Impor Shapefile</h3>
                        <p class="text-xs text-ink-soft mt-0.5 leading-relaxed">
                            Muat template batas RT/RW di lokasi GPS Anda atau unggah arsip <strong>Shapefile Batas Administrasi RT &amp; RW Terbaru</strong> (<code>.zip</code> berisi <code>.shp</code>+<code>.dbf</code> atau <code>.geojson</code>), lalu klik langsung poligon di peta untuk diberi nama.
                        </p>
                    </div>
                    <span class="w-9 h-9 rounded-xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-2.5">
                    <button
                        type="button"
                        id="btn-load-template"
                        onclick="window.SigapWilayahStudio?.loadOfficialTemplate()"
                        class="w-full h-10 px-4 rounded-full bg-primary-light text-primary hover:bg-primary hover:text-white ring-1 ring-primary/20 text-xs font-semibold inline-flex items-center justify-center gap-2 transition cursor-pointer"
                    >
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                        Muat Template Batas RT &amp; RW di Lokasi Peta/GPS
                    </button>

                    <label class="w-full flex flex-col items-center justify-center px-4 py-3 rounded-2xl border-2 border-dashed border-primary/25 bg-primary-softer/50 hover:bg-primary-softer hover:border-primary/45 transition cursor-pointer text-center">
                        <div class="flex items-center gap-2 text-xs font-semibold text-primary">
                            <i data-lucide="upload" class="w-4 h-4"></i>
                            <span>Unggah Shapefile (.zip / .shp) atau .geojson</span>
                        </div>
                        <span class="text-[11px] text-ink-muted mt-0.5">Mendukung WGS84, Web Mercator &amp; UTM Indonesia + atribut .dbf</span>
                        <input
                            type="file"
                            id="shapefile-upload-input"
                            accept=".zip,.shp,.geojson,.json"
                            onchange="window.SigapWilayahStudio?.uploadShapefile(event)"
                            class="sr-only"
                        >
                    </label>

                    <details class="text-xs text-ink-soft rounded-xl bg-primary-softer/50 px-3 py-2 ring-1 ring-primary/[0.06]">
                        <summary class="cursor-pointer font-semibold text-ink">Unggah .dbf &amp; .prj terpisah? (jika mengunggah file .shp lepas)</summary>
                        <div class="mt-2.5 space-y-2 pb-1">
                            <div>
                                <label class="block text-[11px] font-medium text-ink-soft mb-1">Berkas Atribut Nama Wilayah (.dbf opsional)</label>
                                <input type="file" id="shapefile-dbf-input" accept=".dbf" class="block w-full text-[11px] text-ink-soft file:mr-2 file:py-1 file:px-2.5 file:rounded-full file:border-0 file:bg-white file:text-primary file:font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-ink-soft mb-1">Berkas Proyeksi Koordinat (.prj opsional)</label>
                                <input type="file" id="shapefile-prj-input" accept=".prj" class="block w-full text-[11px] text-ink-soft file:mr-2 file:py-1 file:px-2.5 file:rounded-full file:border-0 file:bg-white file:text-primary file:font-semibold">
                            </div>
                        </div>
                    </details>
                </div>

                <div id="shapefile-feedback" class="hidden rounded-xl px-3.5 py-2.5 text-xs font-medium"></div>

                {{-- Daftar Poligon Shapefile / Template untuk Klik & Label --}}
                <div id="shapefile-browser" class="hidden space-y-2.5 pt-2 border-t border-primary/[0.08]">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p id="shapefile-meta-title" class="text-xs font-bold text-ink">Bidang Terdeteksi</p>
                            <p id="shapefile-meta-sub" class="text-[11px] text-ink-muted"></p>
                        </div>
                        <button
                            type="button"
                            onclick="window.SigapWilayahStudio?.clearShapefileLayer()"
                            class="text-[11px] font-semibold text-danger hover:underline cursor-pointer"
                        >
                            Tutup Lapisan
                        </button>
                    </div>

                    <input
                        type="search"
                        id="shapefile-filter-input"
                        oninput="window.SigapWilayahStudio?.filterFeatureList(this.value)"
                        placeholder="Cari nama/kode RT atau RW di daftar..."
                        class="w-full h-9 px-3.5 rounded-full bg-primary-softer/70 ring-1 ring-primary/[0.12] text-xs text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                    >

                    <div id="shapefile-feature-list" class="max-h-52 overflow-y-auto space-y-1.5 pr-1"></div>
                </div>
            </div>

            {{-- Panel 2: Formulir Penamaan / Label & Simpan Wilayah --}}
            <div class="rounded-[22px] bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft p-5">
                <div class="flex items-center justify-between gap-2 mb-4 pb-3 border-b border-primary/[0.06]">
                    <div>
                        <h3 class="font-heading font-bold text-base text-ink">Label &amp; Identitas Wilayah</h3>
                        <p class="text-xs text-ink-soft">Lengkapi nama label setelah memilih atau menggambar poligon.</p>
                    </div>
                    <span class="w-8 h-8 rounded-xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="tag" class="w-4 h-4"></i>
                    </span>
                </div>

                <form method="POST" action="{{ $formAction }}" class="space-y-4">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="wilayah-tipe-input" class="block text-xs font-semibold text-ink mb-1.5">
                                Tingkat Wilayah <span class="text-danger">*</span>
                            </label>
                            <select
                                id="wilayah-tipe-input"
                                name="tipe"
                                required
                                class="w-full h-10 px-3.5 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
                            >
                                @foreach (['rt' => 'RT', 'rw' => 'RW', 'dusun' => 'Dusun', 'desa' => 'Desa'] as $val => $label)
                                    <option value="{{ $val }}" @selected($currentTipe === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('tipe')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="wilayah-parent-input" class="block text-xs font-semibold text-ink mb-1.5">
                                Wilayah Induk
                            </label>
                            <select
                                id="wilayah-parent-input"
                                name="parent_id"
                                class="w-full h-10 px-3.5 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
                            >
                                <option value="">Tanpa Induk (Tingkat Desa)</option>
                                @foreach ($parents as $parent)
                                    <option value="{{ $parent->id }}" @selected((string) $currentParent === (string) $parent->id)>
                                        [{{ strtoupper($parent->tipe) }}] {{ $parent->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('parent_id')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="wilayah-nama-input" class="block text-xs font-semibold text-ink mb-1.5">
                            Nama / Label Wilayah <span class="text-danger">*</span>
                        </label>
                        <input
                            id="wilayah-nama-input"
                            type="text"
                            name="nama"
                            value="{{ $currentNama }}"
                            required
                            placeholder="Contoh: RT 03 / RW 01"
                            class="w-full h-11 px-4 rounded-full bg-white ring-1 ring-primary/[0.15] text-sm font-medium text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/35"
                        >
                        @error('nama')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="wilayah-kode-input" class="block text-xs font-semibold text-ink mb-1.5">
                            Kode Wilayah (Opsional)
                        </label>
                        <input
                            id="wilayah-kode-input"
                            type="text"
                            name="kode"
                            value="{{ $currentKode }}"
                            placeholder="Contoh: RT-03"
                            class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] font-mono text-xs text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                        >
                        @error('kode')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Indikator Status Poligon --}}
                    <div id="geojson-status-box" class="rounded-2xl p-3.5 ring-1 ring-primary/15 bg-primary-softer/70 text-xs">
                        <div class="flex items-start gap-2.5">
                            <i data-lucide="pentagon" class="w-4 h-4 text-primary shrink-0 mt-0.5"></i>
                            <div class="min-w-0 flex-1">
                                <p id="geojson-status-title" class="font-semibold text-ink">Batas Poligon GeoJSON</p>
                                <p id="geojson-status-desc" class="text-ink-soft mt-0.5">
                                    {{ filled($geojsonText) ? 'Poligon tersimpan siap disunting pada peta di sebelah kiri.' : 'Belum ada poligon. Gambar di peta atau klik bidang Shapefile/Template.' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <details class="rounded-2xl bg-primary-softer/40 ring-1 ring-primary/[0.08] px-3.5 py-2.5">
                        <summary class="text-xs font-semibold text-ink cursor-pointer select-none">
                            Lihat / Tempel Koordinat GeoJSON Mentah
                        </summary>
                        <div class="mt-2.5">
                            <textarea
                                id="wilayah-geojson-input"
                                name="geojson"
                                rows="5"
                                placeholder='{"type":"Polygon","coordinates":[[[110.14,-7.15],[110.15,-7.15],[110.15,-7.16],[110.14,-7.15]]]}'
                                class="w-full p-3 rounded-xl bg-white ring-1 ring-primary/[0.12] font-mono text-[11px] text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
                            >{{ $geojsonText }}</textarea>
                            <button
                                type="button"
                                onclick="window.SigapWilayahStudio?.syncMapFromTextarea(true)"
                                class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white ring-1 ring-primary/15 text-[11px] font-semibold text-primary hover:bg-primary-light/50 cursor-pointer"
                            >
                                Terapkan GeoJSON ke Peta
                            </button>
                        </div>
                    </details>
                    @error('geojson')
                        <p class="text-xs text-danger">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col sm:flex-row gap-2.5 pt-3 border-t border-primary/[0.06]">
                        <x-button :href="route('admin.wilayah.index')" variant="outline" size="md" class="sm:w-1/3 justify-center">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" size="md" icon="save" class="sm:w-2/3 justify-center">
                            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Wilayah' }}
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js" crossorigin=""></script>
    <script>
        window.SigapWilayahStudioConfig = @json($studioConfig);

        window.SigapWilayahStudio = {
            config: null,
            map: null,
            osmLayer: null,
            satLayer: null,
            existingLayerGroup: null,
            shapefileLayerGroup: null,
            drawnItems: null,
            gpsGroup: null,
            gpsMarker: null,
            gpsCircle: null,
            drawHandler: null,
            editHandler: null,
            isEditingVertices: false,
            shapefileFeatures: [],
            featureLayers: [],
            selectedFeatureIndex: null,
            lastGpsCoords: null,

            init() {
                const el = document.getElementById('wilayah-studio-map');
                if (!el || typeof L === 'undefined') return;

                this.config = window.SigapWilayahStudioConfig || {};

                if (this.map) {
                    this.map.remove();
                    this.map = null;
                }

                this.isEditingVertices = false;
                this.selectedFeatureIndex = null;

                const lat = Number(this.config.defaultLat ?? -7.150975);
                const lng = Number(this.config.defaultLng ?? 110.140259);
                const zoom = Number(this.config.defaultZoom ?? 15);

                this.map = L.map(el, { zoomControl: true }).setView([lat, lng], zoom);

                this.osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 20,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(this.map);

                this.satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 20,
                    attribution: 'Tiles &copy; Esri'
                });

                this.existingLayerGroup = new L.FeatureGroup().addTo(this.map);
                this.shapefileLayerGroup = new L.FeatureGroup().addTo(this.map);
                this.drawnItems = new L.FeatureGroup().addTo(this.map);
                this.gpsGroup = new L.LayerGroup().addTo(this.map);

                this.renderExistingContext();

                if (L.Control && L.Control.Draw) {
                    this.map.addControl(new L.Control.Draw({
                        position: 'topleft',
                        edit: { featureGroup: this.drawnItems, remove: true },
                        draw: {
                            polygon: {
                                allowIntersection: false,
                                showArea: true,
                                shapeOptions: { color: '#1B5E3B', weight: 3, fillColor: '#A7C957', fillOpacity: 0.42 }
                            },
                            polyline: false,
                            rectangle: { shapeOptions: { color: '#1B5E3B', weight: 3, fillColor: '#A7C957', fillOpacity: 0.42 } },
                            circle: false,
                            marker: false,
                            circlemarker: false,
                        }
                    }));

                    this.map.on(L.Draw.Event.CREATED, (event) => {
                        this.stopEditVertices();
                        this.drawnItems.clearLayers();
                        this.drawnItems.addLayer(event.layer);
                        this.syncTextareaFromGeometry(event.layer.toGeoJSON().geometry);
                        this.updateHint('Poligon baru selesai digambar. Lengkapi Nama Wilayah lalu klik Simpan.');
                    });

                    this.map.on(L.Draw.Event.EDITED, () => {
                        this.syncTextareaFromDrawn();
                    });

                    this.map.on(L.Draw.Event.DELETED, () => {
                        if (this.drawnItems.getLayers().length === 0) {
                            this.clearActiveGeometry(false);
                        } else {
                            this.syncTextareaFromDrawn();
                        }
                    });
                }

                this.syncMapFromTextarea(true);
                setTimeout(() => this.map && this.map.invalidateSize(), 200);

                if (this.config.autoLocateOnOpen) {
                    this.locateGps(false);
                }
            },

            renderExistingContext() {
                const list = Array.isArray(this.config.existingWilayah) ? this.config.existingWilayah : [];
                this.existingLayerGroup.clearLayers();

                list.forEach((item) => {
                    if (!item?.geojson) return;
                    try {
                        const layer = L.geoJSON(item.geojson, {
                            style: {
                                color: '#64748B',
                                weight: 1.5,
                                dashArray: '5, 5',
                                fillColor: '#94A3B8',
                                fillOpacity: 0.12,
                            }
                        });

                        layer.eachLayer((sub) => {
                            sub.bindTooltip(`[${String(item.tipe || '').toUpperCase()}] ${item.nama}`, {
                                sticky: true,
                                className: 'wilayah-label-tooltip',
                            });
                            this.existingLayerGroup.addLayer(sub);
                        });
                    } catch (e) {
                        // Lewati poligon yang tidak valid
                    }
                });
            },

            setBasemap(mode) {
                if (!this.map) return;
                const osmBtn = document.getElementById('basemap-osm');
                const satBtn = document.getElementById('basemap-sat');

                if (mode === 'satellite') {
                    if (this.map.hasLayer(this.osmLayer)) this.map.removeLayer(this.osmLayer);
                    if (!this.map.hasLayer(this.satLayer)) this.satLayer.addTo(this.map);
                    osmBtn?.classList.remove('bg-primary', 'text-white');
                    osmBtn?.classList.add('text-ink-soft');
                    satBtn?.classList.add('bg-primary', 'text-white');
                    satBtn?.classList.remove('text-ink-soft');
                } else {
                    if (this.map.hasLayer(this.satLayer)) this.map.removeLayer(this.satLayer);
                    if (!this.map.hasLayer(this.osmLayer)) this.osmLayer.addTo(this.map);
                    satBtn?.classList.remove('bg-primary', 'text-white');
                    satBtn?.classList.add('text-ink-soft');
                    osmBtn?.classList.add('bg-primary', 'text-white');
                    osmBtn?.classList.remove('text-ink-soft');
                }
            },

            locateGps(manualTrigger = true) {
                const dot = document.getElementById('gps-status-dot');
                const text = document.getElementById('gps-status-text');

                if (!navigator.geolocation) {
                    if (dot) dot.className = 'w-2 h-2 rounded-full bg-warning';
                    if (text) text.textContent = 'Browser tidak mendukung GPS';
                    return;
                }

                if (dot) dot.className = 'w-2 h-2 rounded-full bg-amber-500 animate-pulse';
                if (text) text.textContent = 'Mendeteksi titik GPS...';

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        const acc = Math.round(pos.coords.accuracy || 0);
                        this.lastGpsCoords = { lat, lng, acc };

                        this.gpsGroup.clearLayers();
                        this.gpsCircle = L.circle([lat, lng], {
                            radius: Math.min(Math.max(acc, 12), 180),
                            color: '#10B981',
                            weight: 1.5,
                            fillColor: '#34D399',
                            fillOpacity: 0.16,
                        }).addTo(this.gpsGroup);

                        this.gpsMarker = L.circleMarker([lat, lng], {
                            radius: 8,
                            color: '#FFFFFF',
                            weight: 3,
                            fillColor: '#10B981',
                            fillOpacity: 1,
                        }).bindPopup(
                            `<strong>Posisi GPS Anda</strong><br><span style="font-size:11px">${lat.toFixed(6)}, ${lng.toFixed(6)} (&plusmn;${acc} m)</span>`
                        ).addTo(this.gpsGroup);

                        if (this.map) {
                            this.map.flyTo([lat, lng], 17, { duration: 0.9 });
                        }

                        if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-200';
                        if (text) text.textContent = `GPS Terkunci (${lat.toFixed(5)}, ${lng.toFixed(5)} • ±${acc} m)`;

                        this.updateHint(`Peta diarahkan ke lokasi GPS (${lat.toFixed(5)}, ${lng.toFixed(5)}). Anda dapat langsung menggambar atau memuat Template RT/RW di titik ini.`);
                    },
                    (err) => {
                        if (dot) dot.className = 'w-2 h-2 rounded-full bg-danger';
                        const msg = err.code === 1
                            ? 'Izin GPS ditolak browser'
                            : (err.code === 3 ? 'Timeout sinyal GPS' : 'Lokasi GPS tidak tersedia');
                        if (text) text.textContent = msg;

                        if (manualTrigger) {
                            this.updateHint(`${msg}. Pastikan izin lokasi diaktifkan atau geser peta secara manual.`);
                        }
                    },
                    { enableHighAccuracy: true, timeout: 9000, maximumAge: 30000 }
                );
            },

            startManualDraw() {
                if (!this.map || !L.Draw || !L.Draw.Polygon) return;
                this.stopEditVertices();
                this.drawHandler = new L.Draw.Polygon(this.map, {
                    allowIntersection: false,
                    showArea: true,
                    shapeOptions: { color: '#1B5E3B', weight: 3, fillColor: '#A7C957', fillOpacity: 0.42 }
                });
                this.drawHandler.enable();
                this.updateHint('Klik titik-titik sudut batas wilayah pada peta. Klik titik pertama kembali (atau double-click) untuk menyelesaikan.');
            },

            toggleEditVertices() {
                if (!this.map || !this.drawnItems || this.drawnItems.getLayers().length === 0) {
                    this.updateHint('Belum ada poligon aktif di peta untuk diedit titiknya.');
                    return;
                }

                if (this.isEditingVertices) {
                    this.editHandler?.save();
                    this.stopEditVertices();
                    this.syncTextareaFromDrawn();
                    this.updateHint('Perubahan titik poligon telah diterapkan.');
                    return;
                }

                if (L.EditToolbar && L.EditToolbar.Edit) {
                    this.editHandler = new L.EditToolbar.Edit(this.map, {
                        featureGroup: this.drawnItems,
                    });
                    this.editHandler.enable();
                    this.isEditingVertices = true;

                    const labelEl = document.getElementById('btn-edit-vertices-label');
                    const btnEl = document.getElementById('btn-edit-vertices');
                    if (labelEl) labelEl.textContent = 'Selesai Edit Titik';
                    if (btnEl) {
                        btnEl.classList.remove('bg-white', 'text-ink');
                        btnEl.classList.add('bg-amber-500', 'text-white');
                    }
                    this.updateHint('Geser titik putih sudut poligon untuk menyesuaikan batas, lalu klik "Selesai Edit Titik".');
                }
            },

            stopEditVertices() {
                if (this.editHandler) {
                    try { this.editHandler.disable(); } catch (e) {}
                    this.editHandler = null;
                }
                this.isEditingVertices = false;
                const labelEl = document.getElementById('btn-edit-vertices-label');
                const btnEl = document.getElementById('btn-edit-vertices');
                if (labelEl) labelEl.textContent = 'Ubah Titik Poligon';
                if (btnEl) {
                    btnEl.classList.add('bg-white', 'text-ink');
                    btnEl.classList.remove('bg-amber-500', 'text-white');
                }
            },

            async loadOfficialTemplate() {
                this.showFeedback('Memuat template batas administrasi RT & RW...', 'info');
                const center = this.lastGpsCoords
                    ? this.lastGpsCoords
                    : (this.map ? this.map.getCenter() : { lat: this.config.defaultLat, lng: this.config.defaultLng });

                try {
                    const url = `${this.config.templateUrl}?lat=${encodeURIComponent(center.lat)}&lng=${encodeURIComponent(center.lng)}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();

                    if (!res.ok) {
                        throw new Error(data.message || 'Gagal memuat template batas RT/RW.');
                    }

                    this.renderSelectableFeatures(data);
                    this.showFeedback(`Template dimuat (${data.features.length} blok RT & RW). Klik langsung bidang di peta lalu beri label.`, 'success');
                } catch (err) {
                    this.showFeedback(err.message || 'Gagal memuat template batas RT/RW.', 'error');
                }
            },

            async uploadShapefile(event) {
                const file = event.target.files?.[0];
                if (!file) return;

                this.showFeedback(`Memproses berkas "${file.name}"...`, 'info');

                const formData = new FormData();
                formData.append('file', file);

                const dbfInput = document.getElementById('shapefile-dbf-input');
                const prjInput = document.getElementById('shapefile-prj-input');
                if (dbfInput?.files?.[0]) formData.append('dbf_file', dbfInput.files[0]);
                if (prjInput?.files?.[0]) formData.append('prj_file', prjInput.files[0]);

                try {
                    const res = await fetch(this.config.parseShapefileUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.config.csrfToken,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });

                    const data = await res.json();
                    if (!res.ok) {
                        throw new Error(data.message || 'Gagal memproses berkas Shapefile.');
                    }

                    this.renderSelectableFeatures(data);
                    const crsInfo = data.meta?.crs ? ` · ${data.meta.crs}` : '';
                    this.showFeedback(
                        `Berhasil membaca ${data.features.length} bidang wilayah dari "${data.meta?.source_name || file.name}"${crsInfo}. Klik bidang di peta untuk memberi label & menyimpan.`,
                        'success'
                    );
                } catch (err) {
                    this.showFeedback(err.message || 'Shapefile gagal diproses.', 'error');
                } finally {
                    event.target.value = '';
                }
            },

            renderSelectableFeatures(collection) {
                this.shapefileLayerGroup.clearLayers();
                this.featureLayers = [];
                this.shapefileFeatures = Array.isArray(collection?.features) ? collection.features : [];
                this.selectedFeatureIndex = null;

                const browser = document.getElementById('shapefile-browser');
                const listEl = document.getElementById('shapefile-feature-list');
                const titleEl = document.getElementById('shapefile-meta-title');
                const subEl = document.getElementById('shapefile-meta-sub');

                if (titleEl) titleEl.textContent = collection?.meta?.source_name || 'Bidang Shapefile';
                if (subEl) {
                    subEl.textContent = `${this.shapefileFeatures.length} poligon siap dipilih` + (collection?.meta?.crs ? ` • ${collection.meta.crs}` : '');
                }

                if (listEl) listEl.innerHTML = '';

                this.shapefileFeatures.forEach((feature, index) => {
                    const sug = feature?.properties?._sigap || {};
                    const labelNama = sug.suggested_nama || `Bidang ${index + 1}`;
                    const labelKode = sug.suggested_kode || '';
                    const labelTipe = String(sug.suggested_tipe || 'rt').toUpperCase();

                    const layer = L.geoJSON(feature, {
                        style: {
                            color: '#0284C7',
                            weight: 2,
                            fillColor: '#38BDF8',
                            fillOpacity: 0.22,
                        }
                    });

                    layer.eachLayer((subLayer) => {
                        subLayer.bindTooltip(`<strong>${labelNama}</strong><br><span style="font-size:10px">Klik untuk pilih &amp; beri label</span>`, {
                            sticky: true,
                            className: 'wilayah-label-tooltip',
                        });
                        subLayer.on('click', () => this.selectFeature(index));
                        subLayer.on('mouseover', () => {
                            if (this.selectedFeatureIndex !== index) {
                                subLayer.setStyle({ weight: 3, fillOpacity: 0.36 });
                            }
                        });
                        subLayer.on('mouseout', () => {
                            if (this.selectedFeatureIndex !== index) {
                                subLayer.setStyle({ color: '#0284C7', weight: 2, fillColor: '#38BDF8', fillOpacity: 0.22 });
                            }
                        });
                        this.shapefileLayerGroup.addLayer(subLayer);
                        this.featureLayers[index] = subLayer;
                    });

                    if (listEl) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.dataset.search = `${labelNama} ${labelKode} ${labelTipe}`.toLowerCase();
                        btn.dataset.featureIndex = String(index);
                        btn.onclick = () => this.selectFeature(index);
                        btn.className = 'w-full text-left px-3 py-2 rounded-xl bg-primary-softer/70 hover:bg-primary-light ring-1 ring-primary/[0.08] flex items-center justify-between gap-2 transition cursor-pointer';
                        btn.innerHTML = `
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs font-semibold text-ink truncate">${this.escapeHtml(labelNama)}</span>
                                <span class="block text-[10.5px] text-ink-muted">${this.escapeHtml(labelKode || 'Tanpa kode')}</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-white text-primary text-[10px] font-bold ring-1 ring-primary/15 shrink-0">${this.escapeHtml(labelTipe)}</span>
                        `;
                        listEl.appendChild(btn);
                    }
                });

                browser?.classList.remove('hidden');

                if (this.map && this.shapefileLayerGroup.getLayers().length > 0) {
                    this.map.fitBounds(this.shapefileLayerGroup.getBounds(), { padding: [36, 36] });
                }

                this.updateHint('Bidang batas RT/RW sudah tampil di peta. Klik langsung salah satu poligon untuk mengisi geometri & memberi label.');
            },

            selectFeature(index) {
                const feature = this.shapefileFeatures[index];
                if (!feature || !feature.geometry) return;

                this.stopEditVertices();
                this.selectedFeatureIndex = index;

                // Sorot ulang semua feature shapefile
                this.featureLayers.forEach((l, i) => {
                    if (!l) return;
                    if (i === index) {
                        l.setStyle({ color: '#1B5E3B', weight: 3, fillColor: '#A7C957', fillOpacity: 0.45 });
                    } else {
                        l.setStyle({ color: '#0284C7', weight: 2, fillColor: '#38BDF8', fillOpacity: 0.16 });
                    }
                });

                // Tandai item aktif di daftar kanan
                document.querySelectorAll('#shapefile-feature-list button').forEach((btn) => {
                    const active = Number(btn.dataset.featureIndex) === index;
                    btn.classList.toggle('bg-primary', active);
                    btn.classList.toggle('bg-primary-softer/70', !active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('ring-primary', active);
                    btn.querySelectorAll('span.text-ink, span.text-ink-muted').forEach((sp) => {
                        sp.classList.toggle('text-white', active);
                    });
                });

                // Muat ke drawnItems agar bisa langsung disunting titiknya bila diperlukan
                this.syncTextareaFromGeometry(feature.geometry);
                this.syncMapFromTextarea(true);

                // Isi saran nama, kode, tipe pada form label
                const sug = feature?.properties?._sigap || {};
                const namaInput = document.getElementById('wilayah-nama-input');
                const kodeInput = document.getElementById('wilayah-kode-input');
                const tipeInput = document.getElementById('wilayah-tipe-input');

                if (namaInput && sug.suggested_nama) {
                    namaInput.value = sug.suggested_nama;
                }
                if (kodeInput && sug.suggested_kode) {
                    kodeInput.value = sug.suggested_kode;
                }
                if (tipeInput && sug.suggested_tipe && ['rt', 'rw', 'dusun', 'desa'].includes(sug.suggested_tipe)) {
                    tipeInput.value = sug.suggested_tipe;
                }

                namaInput?.focus();
                namaInput?.select();
                this.updateHint(`Terpilih <strong>${this.escapeHtml(sug.suggested_nama || 'Bidang')}</strong>. Sesuaikan Nama Label di panel kanan (atau edit titik di peta), lalu klik Simpan.`);
            },

            filterFeatureList(query) {
                const needle = String(query || '').trim().toLowerCase();
                document.querySelectorAll('#shapefile-feature-list button').forEach((btn) => {
                    const hay = btn.dataset.search || '';
                    btn.classList.toggle('hidden', needle !== '' && !hay.includes(needle));
                });
            },

            clearShapefileLayer() {
                this.shapefileLayerGroup?.clearLayers();
                this.shapefileFeatures = [];
                this.featureLayers = [];
                this.selectedFeatureIndex = null;
                document.getElementById('shapefile-browser')?.classList.add('hidden');
                document.getElementById('shapefile-feedback')?.classList.add('hidden');
            },

            syncTextareaFromDrawn() {
                const layers = this.drawnItems ? this.drawnItems.getLayers() : [];
                if (layers.length === 0) {
                    this.clearActiveGeometry(false);
                    return;
                }

                const geoms = layers.map((l) => l.toGeoJSON().geometry).filter(Boolean);
                if (geoms.length === 1) {
                    this.syncTextareaFromGeometry(geoms[0]);
                } else {
                    const polys = [];
                    geoms.forEach((g) => {
                        if (g.type === 'Polygon') polys.push(g.coordinates);
                        if (g.type === 'MultiPolygon') polys.push(...g.coordinates);
                    });
                    this.syncTextareaFromGeometry({ type: 'MultiPolygon', coordinates: polys });
                }
            },

            syncTextareaFromGeometry(geometry) {
                const ta = document.getElementById('wilayah-geojson-input');
                if (ta) {
                    ta.value = JSON.stringify(geometry, null, 2);
                }
                this.updateGeometryTelemetry(geometry);
            },

            syncMapFromTextarea(fitView = false) {
                const ta = document.getElementById('wilayah-geojson-input');
                if (!ta || !this.drawnItems) return;

                const raw = ta.value.trim();
                this.drawnItems.clearLayers();

                if (!raw) {
                    this.updateGeometryTelemetry(null);
                    return;
                }

                try {
                    let parsed = JSON.parse(raw);
                    if (parsed.type === 'Feature' && parsed.geometry) parsed = parsed.geometry;
                    if (parsed.type === 'FeatureCollection' && parsed.features?.[0]?.geometry) parsed = parsed.features[0].geometry;

                    const layer = L.geoJSON(parsed, {
                        style: { color: '#1B5E3B', weight: 3, fillColor: '#A7C957', fillOpacity: 0.42 }
                    });
                    layer.eachLayer((l) => this.drawnItems.addLayer(l));

                    if (fitView && this.map && this.drawnItems.getLayers().length > 0) {
                        this.map.fitBounds(this.drawnItems.getBounds(), { padding: [45, 45], maxZoom: 18 });
                    }

                    this.updateGeometryTelemetry(parsed);
                } catch (e) {
                    this.updateGeometryTelemetry(null);
                }
            },

            clearActiveGeometry(clearInput = true) {
                this.stopEditVertices();
                this.drawnItems?.clearLayers();
                if (clearInput) {
                    const ta = document.getElementById('wilayah-geojson-input');
                    if (ta) ta.value = '';
                }
                this.updateGeometryTelemetry(null);
            },

            updateGeometryTelemetry(geometry) {
                const tele = document.getElementById('geometry-telemetry');
                const box = document.getElementById('geojson-status-box');
                const title = document.getElementById('geojson-status-title');
                const desc = document.getElementById('geojson-status-desc');

                if (!geometry || !['Polygon', 'MultiPolygon'].includes(geometry.type)) {
                    if (tele) tele.textContent = 'Belum ada poligon batas dipilih.';
                    if (title) title.textContent = 'Poligon Belum Diatur';
                    if (desc) desc.textContent = 'Gambar langsung di peta atau klik bidang dari Shapefile / Template RT-RW.';
                    box?.classList.remove('bg-emerald-50', 'ring-emerald-300');
                    box?.classList.add('bg-primary-softer/70', 'ring-primary/15');
                    return;
                }

                const pts = this.countVertices(geometry);
                const areaM2 = this.approxPolygonAreaM2(geometry);
                const areaLabel = areaM2 >= 10000
                    ? `${(areaM2 / 10000).toFixed(2)} ha`
                    : `${Math.round(areaM2).toLocaleString('id-ID')} m²`;

                const summary = `Poligon ${geometry.type} siap disimpan • ${pts} titik sudut • Perkiraan luas ~${areaLabel}`;
                if (tele) tele.textContent = summary;
                if (title) title.textContent = 'Poligon Batas Siap Disimpan';
                if (desc) desc.textContent = summary;
                box?.classList.add('bg-emerald-50', 'ring-emerald-300');
                box?.classList.remove('bg-primary-softer/70', 'ring-primary/15');
            },

            countVertices(geometry) {
                if (geometry.type === 'Polygon') {
                    return (geometry.coordinates?.[0]?.length || 1) - 1;
                }
                if (geometry.type === 'MultiPolygon') {
                    return (geometry.coordinates || []).reduce((sum, poly) => sum + Math.max((poly?.[0]?.length || 1) - 1, 0), 0);
                }
                return 0;
            },

            approxPolygonAreaM2(geometry) {
                const ringArea = (ring) => {
                    if (!Array.isArray(ring) || ring.length < 3) return 0;
                    const rad = Math.PI / 180;
                    let total = 0;
                    for (let i = 0; i < ring.length - 1; i++) {
                        const [lon1, lat1] = ring[i];
                        const [lon2, lat2] = ring[i + 1];
                        total += (lon2 - lon1) * rad * (2 + Math.sin(lat1 * rad) + Math.sin(lat2 * rad));
                    }
                    return Math.abs(total * 6378137 * 6378137 / 2);
                };

                if (geometry.type === 'Polygon') {
                    return ringArea(geometry.coordinates?.[0]);
                }
                if (geometry.type === 'MultiPolygon') {
                    return (geometry.coordinates || []).reduce((acc, poly) => acc + ringArea(poly?.[0]), 0);
                }
                return 0;
            },

            showFeedback(message, tone = 'info') {
                const el = document.getElementById('shapefile-feedback');
                if (!el) return;
                el.className = 'rounded-xl px-3.5 py-2.5 text-xs font-medium ';
                if (tone === 'success') {
                    el.className += 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200';
                } else if (tone === 'error') {
                    el.className += 'bg-danger/10 text-danger ring-1 ring-danger/25';
                } else {
                    el.className += 'bg-primary-light/70 text-primary ring-1 ring-primary/15';
                }
                el.textContent = message;
                el.classList.remove('hidden');
            },

            updateHint(htmlText) {
                const el = document.getElementById('studio-map-hint-text');
                if (el) el.innerHTML = htmlText;
            },

            escapeHtml(str) {
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }
        };

        document.addEventListener('DOMContentLoaded', () => window.SigapWilayahStudio.init());
        document.addEventListener('livewire:navigated', () => {
            if (document.getElementById('wilayah-studio-map')) {
                window.SigapWilayahStudio.init();
            }
        });
    </script>
@endpush
