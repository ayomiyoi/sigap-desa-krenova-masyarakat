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
    <div class="max-w-4xl" data-gsap="fade-up">
        <x-card title="Formulir Laporan Masalah" subtitle="Lengkapi detail kejadian, titik lokasi pada peta, dan foto bukti">
            <form id="sigap-laporan-form" method="POST" action="{{ route('masyarakat.laporan.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-input label="Judul Laporan" name="judul" :value="old('judul')" placeholder="Contoh: Jalan berlubang di depan balai RT" required />
                    <x-select label="Kategori Laporan" name="kategori_id" required>
                        <option value="">Pilih Kategori...</option>
                        @foreach ($kategoriList as $kategori)
                            <option value="{{ $kategori->id }}" @selected((string) old('kategori_id') === (string) $kategori->id)>{{ $kategori->nama }}</option>
                        @endforeach
                    </x-select>
                </div>

                <x-textarea label="Deskripsi" name="deskripsi" rows="4" :value="old('deskripsi')" placeholder="Jelaskan kondisi masalah, dampak, dan patokan lokasi agar mudah ditindaklanjuti..." required />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-select label="Wilayah RT Tujuan" name="rt_id" required>
                        <option value="">Pilih RT...</option>
                        @foreach ($rtList as $rt)
                            <option value="{{ $rt->id }}" @selected((string) $defaultRtId === (string) $rt->id)>{{ $rt->nama }}</option>
                        @endforeach
                    </x-select>
                    <x-input id="alamat_lokasi" label="Alamat Lokasi" name="alamat_lokasi" :value="old('alamat_lokasi')" placeholder="Otomatis terisi dari pin peta atau ketik manual" />
                </div>

                {{-- FR-LAP-03: Peta Interaktif + GPS + Reverse Geocoding --}}
                <div class="space-y-3 p-4 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold text-ink">Titik Lokasi pada Peta <span class="text-danger">*</span></p>
                            <p class="text-[11px] text-ink-soft">Klik peta atau geser pin untuk menentukan lokasi tepat kejadian.</p>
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

                    <div id="sigap-laporan-picker-map" class="w-full h-64 rounded-2xl overflow-hidden ring-1 ring-primary/[0.12] bg-white"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input id="latitude" label="Latitude" name="latitude" type="number" step="any" :value="old('latitude', pengaturan('koordinat_lat', -7.150975))" required />
                        <x-input id="longitude" label="Longitude" name="longitude" type="number" step="any" :value="old('longitude', pengaturan('koordinat_lng', 110.140259))" required />
                    </div>
                </div>

                {{-- FR-LAP-05: Unggah Bukti Foto (maks. 5, <= 5 MB, kompres otomatis di klien) --}}
                <div class="space-y-2.5">
                    <label for="foto" class="block text-xs font-semibold text-ink">
                        Bukti Foto <span class="text-danger">*</span>
                        <span class="font-normal text-ink-soft">(minimal 1, maksimal 5 file, JPG/PNG, maks. 5 MB/file)</span>
                    </label>
                    <input
                        id="foto"
                        name="foto[]"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png"
                        required
                        class="w-full text-sm text-ink file:mr-4 file:rounded-full file:border-0 file:bg-primary-light/80 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary-light"
                    />
                    <p id="sigap-foto-info" class="text-[11px] text-ink-soft"></p>
                    <div id="sigap-foto-preview" class="hidden grid grid-cols-2 sm:grid-cols-5 gap-2.5 pt-1"></div>

                    @error('foto')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                    @error('foto.*')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                    <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md">Batal</x-button>
                    <x-button type="submit" variant="primary" size="md" icon="send">Kirim Laporan</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@push('scripts')
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => initMasyarakatCreateLaporan());
        document.addEventListener('livewire:navigated', () => initMasyarakatCreateLaporan());

        function initMasyarakatCreateLaporan() {
            initLaporanMapPicker();
            initLaporanFotoHelper();
        }

        function initLaporanMapPicker() {
            const container = document.getElementById('sigap-laporan-picker-map');
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const alamatInput = document.getElementById('alamat_lokasi');
            const gpsBtn = document.getElementById('sigap-btn-gps');
            const gpsStatus = document.getElementById('sigap-gps-status');

            if (!container || !latInput || !lngInput || typeof L === 'undefined') return;
            if (container._leafletMap) container._leafletMap.remove();

            const defaultLat = parseFloat(latInput.value) || {{ (float) pengaturan('koordinat_lat', -7.150975) }};
            const defaultLng = parseFloat(lngInput.value) || {{ (float) pengaturan('koordinat_lng', 110.140259) }};
            const defaultZoom = {{ (int) pengaturan('zoom_default', 15) }};

            const map = L.map(container).setView([defaultLat, defaultLng], defaultZoom);
            container._leafletMap = map;

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

            const showStatus = (msg) => {
                if (!gpsStatus) return;
                gpsStatus.textContent = msg;
                gpsStatus.classList.remove('hidden');
            };

            const reverseGeocode = async (lat, lng) => {
                if (!alamatInput) return;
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

            const updatePosition = (lat, lng, shouldCenter = false) => {
                const fixedLat = Number(lat).toFixed(7);
                const fixedLng = Number(lng).toFixed(7);
                latInput.value = fixedLat;
                lngInput.value = fixedLng;
                marker.setLatLng([lat, lng]);
                if (shouldCenter) {
                    map.setView([lat, lng], 17);
                }
                reverseGeocode(fixedLat, fixedLng);
            };

            if (alamatInput) {
                alamatInput.addEventListener('input', () => {
                    alamatInput.dataset.userEdited = alamatInput.value.trim() !== '' ? '1' : '';
                });
            }

            marker.on('dragend', (event) => {
                const pos = event.target.getLatLng();
                updatePosition(pos.lat, pos.lng, false);
            });

            map.on('click', (event) => {
                updatePosition(event.latlng.lat, event.latlng.lng, false);
            });

            const syncFromInputs = () => {
                const lat = parseFloat(latInput.value);
                const lng = parseFloat(lngInput.value);
                if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                    marker.setLatLng([lat, lng]);
                    map.panTo([lat, lng]);
                }
            };

            latInput.addEventListener('change', syncFromInputs);
            lngInput.addEventListener('change', syncFromInputs);

            if (gpsBtn && !gpsBtn.dataset.bound) {
                gpsBtn.dataset.bound = '1';
                gpsBtn.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        showStatus('Peramban tidak mendukung GPS. Silakan geser pin pada peta secara manual.');
                        return;
                    }
                    showStatus('Mengambil koordinat GPS Anda...');
                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            updatePosition(position.coords.latitude, position.coords.longitude, true);
                            showStatus('Lokasi GPS berhasil diterapkan. Anda masih dapat menggeser pin bila perlu.');
                        },
                        () => {
                            showStatus('Izin GPS ditolak atau gagal. Silakan klik peta atau geser pin secara manual.');
                        },
                        { enableHighAccuracy: true, timeout: 10000 }
                    );
                });
            }
        }

        function initLaporanFotoHelper() {
            const input = document.getElementById('foto');
            const preview = document.getElementById('sigap-foto-preview');
            const info = document.getElementById('sigap-foto-info');
            if (!input || input.dataset.bound) return;
            input.dataset.bound = '1';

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

            input.addEventListener('change', async () => {
                const selected = Array.from(input.files || []).slice(0, 5);
                if (selected.length === 0) {
                    if (preview) {
                        preview.innerHTML = '';
                        preview.classList.add('hidden');
                    }
                    if (info) info.textContent = '';
                    return;
                }

                const compressed = await Promise.all(selected.map(compressImage));
                if (typeof DataTransfer !== 'undefined') {
                    const dt = new DataTransfer();
                    compressed.forEach((f) => dt.items.add(f));
                    input.files = dt.files;
                }

                if (info) {
                    const totalKb = Math.round(compressed.reduce((acc, f) => acc + f.size, 0) / 1024);
                    info.textContent = `${compressed.length} foto siap diunggah (total ${totalKb} KB).`;
                }

                if (preview) {
                    preview.innerHTML = '';
                    preview.classList.remove('hidden');
                    compressed.forEach((f) => {
                        const url = URL.createObjectURL(f);
                        const img = document.createElement('img');
                        img.src = url;
                        img.alt = f.name;
                        img.className = 'w-full h-24 object-cover rounded-xl ring-1 ring-primary/[0.12]';
                        img.onload = () => URL.revokeObjectURL(url);
                        preview.appendChild(img);
                    });
                }
            });
        }
    </script>
@endpush
