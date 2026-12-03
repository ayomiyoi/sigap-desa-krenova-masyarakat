@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Detail Laporan ' . $laporan->nomor_laporan . ' — SIGAP')
@section('page-title', 'Detail Laporan: ' . $laporan->nomor_laporan)
@section('page-subtitle', 'Riwayat status, progres penanganan, dan peninjauan ulang')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@php
    use Illuminate\Support\Facades\Storage;
@endphp

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('masyarakat.laporan-saya.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Laporan Saya
            </x-button>

            <x-badge :status="$laporan->status" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Kolom Kiri: Informasi Laporan, Progres Penanganan (FR-SAYA-04), Riwayat Status (FR-SAYA-03) --}}
            <div class="lg:col-span-7 space-y-5">
                <x-card title="Informasi Laporan" subtitle="Nomor tiket {{ $laporan->nomor_laporan }}">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <h3 class="font-heading text-xl font-extrabold text-ink">{{ $laporan->judul }}</h3>
                            <x-badge :status="$laporan->status" />
                        </div>

                        <p class="text-sm text-ink-soft leading-relaxed whitespace-pre-line">{{ $laporan->deskripsi }}</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-primary/[0.06] text-sm">
                            <div>
                                <p class="text-xs font-semibold text-ink-soft">Kategori</p>
                                <p class="mt-0.5 font-semibold text-ink">{{ $laporan->kategori?->nama ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-ink-soft">Wilayah RT Tujuan</p>
                                <p class="mt-0.5 font-semibold text-ink">{{ $laporan->rt?->nama ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-ink-soft">Petugas / Penanggung Jawab</p>
                                <p class="mt-0.5 font-semibold text-ink">{{ $laporan->instruksi_penanggung_jawab ?? 'Menunggu penugasan' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-ink-soft">Tanggal Lapor</p>
                                <p class="mt-0.5 font-semibold text-ink tabular-nums">{{ $laporan->created_at?->format('d M Y H:i') }}</p>
                            </div>
                        </div>

                        @if ($laporan->alamat_lokasi)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] text-xs">
                                <span class="font-bold text-primary uppercase tracking-[0.06em]">Alamat Lokasi:</span>
                                <span class="text-ink ml-1">{{ $laporan->alamat_lokasi }}</span>
                            </div>
                        @endif

                        @if ($fotoPaths->isNotEmpty())
                            <div>
                                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-2">Foto Bukti Laporan</p>
                                <div class="grid grid-cols-1 {{ $fotoPaths->count() > 1 ? 'sm:grid-cols-2' : '' }} gap-3">
                                    @foreach ($fotoPaths as $fotoPath)
                                        @if (Storage::disk('public')->exists($fotoPath))
                                            <img src="{{ Storage::disk('public')->url($fotoPath) }}" alt="Bukti laporan {{ $laporan->nomor_laporan }}" class="w-full rounded-2xl ring-1 ring-primary/[0.12] object-cover max-h-[320px]">
                                        @else
                                            <p class="text-xs text-ink-soft">Lampiran foto tercatat ({{ basename($fotoPath) }}).</p>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </x-card>

                {{-- FR-SAYA-04: Progres Penanganan --}}
                <x-card title="Progres Penanganan" subtitle="Tahapan penyelesaian dan catatan perkembangan dari petugas">
                    <div class="space-y-5">
                        <div>
                            <div class="flex items-center justify-between text-xs font-semibold mb-2">
                                <span class="text-ink-soft">Status Tahapan: <strong class="text-ink">{{ $laporan->status?->label() }}</strong></span>
                                <span class="tabular-nums font-bold {{ $progres['is_rejected'] ? 'text-danger' : 'text-primary' }}">
                                    {{ $progres['persentase'] }}%
                                </span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-primary-softer overflow-hidden ring-1 ring-primary/[0.08]">
                                <div
                                    class="h-full rounded-full transition-all duration-300 {{ $progres['is_rejected'] ? 'bg-danger' : ($progres['is_review'] ? 'bg-warning' : 'bg-gradient-to-r from-primary to-secondary') }}"
                                    style="width: {{ $progres['persentase'] }}%;"
                                ></div>
                            </div>
                        </div>

                        {{-- Stepper Tahapan --}}
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5">
                            @foreach ($progres['steps'] as $step)
                                @php
                                    $stepClass = match ($step['state']) {
                                        'done' => 'bg-success/10 text-success ring-success/20',
                                        'current' => 'bg-primary-light text-primary ring-primary/25',
                                        'rejected' => 'bg-danger/10 text-danger ring-danger/25',
                                        default => 'bg-primary-softer/50 text-ink-muted ring-primary/[0.06]',
                                    };
                                    $stepIcon = match ($step['state']) {
                                        'done' => 'check-circle-2',
                                        'current' => 'loader',
                                        'rejected' => 'x-circle',
                                        default => 'circle',
                                    };
                                @endphp
                                <div class="p-2.5 rounded-xl ring-1 {{ $stepClass }} flex flex-col items-center text-center gap-1">
                                    <i data-lucide="{{ $stepIcon }}" class="w-4 h-4"></i>
                                    <span class="text-[11px] font-semibold leading-tight">{{ $step['label'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if ($laporan->instruksi_penanggung_jawab || $laporan->instruksi_target_selesai)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span>Penanggung Jawab: <strong class="text-ink">{{ $laporan->instruksi_penanggung_jawab ?? '-' }}</strong></span>
                                <span>Target Selesai: <strong class="text-ink tabular-nums">{{ $laporan->instruksi_target_selesai?->format('d M Y') ?? '-' }}</strong></span>
                            </div>
                        @endif

                        {{-- Catatan Perkembangan Petugas --}}
                        @if (count($progres['catatan_perkembangan']) > 0)
                            <div class="space-y-2.5">
                                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">Catatan Perkembangan Petugas</p>
                                @foreach ($progres['catatan_perkembangan'] as $catatan)
                                    <div class="p-3.5 rounded-2xl bg-white ring-1 ring-primary/[0.08] text-xs space-y-1">
                                        <p class="font-bold text-primary uppercase tracking-[0.06em]">{{ $catatan['label'] }}</p>
                                        <p class="text-ink leading-relaxed">{{ $catatan['isi'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Foto Bukti Penanganan / Peninjauan --}}
                        @if ($laporan->bukti_peninjauan && Storage::disk('public')->exists($laporan->bukti_peninjauan))
                            <div>
                                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-2">Foto Lampiran Peninjauan / Penanganan</p>
                                <img src="{{ Storage::disk('public')->url($laporan->bukti_peninjauan) }}" alt="Bukti tambahan {{ $laporan->nomor_laporan }}" class="w-full rounded-2xl ring-1 ring-primary/[0.12] object-cover max-h-[260px]">
                            </div>
                        @endif
                    </div>
                </x-card>

                {{-- FR-SAYA-03: Riwayat Status Kronologis --}}
                <x-card title="Riwayat Status" subtitle="Urutan waktu perubahan status beserta catatan pengubah">
                    <ol class="relative border-s border-primary/15 ml-2.5 space-y-4">
                        @foreach ($riwayatStatus as $item)
                            <li class="ms-5">
                                <span class="absolute -start-2 mt-1 w-4 h-4 rounded-full bg-white ring-2 ring-primary flex items-center justify-center">
                                    <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                </span>
                                <div class="p-3.5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.06] space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <x-badge :tone="$item['tone']">{{ $item['status_label'] }}</x-badge>
                                        <span class="text-[11px] font-mono text-ink-soft tabular-nums">
                                            {{ $item['waktu']?->format('d M Y H:i') ?? '-' }}
                                        </span>
                                    </div>
                                    <p class="text-xs font-semibold text-ink">{{ $item['judul'] }}</p>
                                    @if ($item['catatan'])
                                        <p class="text-xs text-ink-soft bg-white/80 rounded-xl px-3 py-2 ring-1 ring-primary/[0.06]">
                                            {{ $item['catatan'] }}
                                        </p>
                                    @endif
                                    <p class="text-[11px] text-ink-muted">Oleh: {{ $item['oleh'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </x-card>
            </div>

            {{-- Kolom Kanan: Peta Mini Lokasi & Ajukan Peninjauan Ulang (FR-SAYA-05) --}}
            <div class="lg:col-span-5 space-y-5">
                <x-card title="Lokasi pada Peta" subtitle="Koordinat {{ $laporan->latitude }}, {{ $laporan->longitude }}">
                    <div id="masyarakat-laporan-map" class="isolate w-full h-48 rounded-2xl overflow-hidden ring-1 ring-primary/[0.1] bg-primary-softer"></div>
                </x-card>

                {{-- FR-SAYA-05: Peninjauan Ulang --}}
                <x-card title="Peninjauan Ulang" subtitle="Ajukan peninjauan bila laporan ditolak atau hasil penanganan belum sesuai">
                    @if ($peninjauan['can_submit'])
                        <div class="mb-4 p-3.5 rounded-2xl bg-warning/10 ring-1 ring-warning/20 text-xs text-ink space-y-1">
                            <p class="font-semibold text-warning">Ketentuan Peninjauan Ulang</p>
                            <p class="text-ink-soft leading-relaxed">
                                Anda dapat mengajukan peninjauan ulang maksimal <strong>1 kali</strong> dalam waktu 7 hari setelah status final
                                (batas hingga <strong class="tabular-nums">{{ $peninjauan['deadline']->format('d M Y H:i') }}</strong>).
                            </p>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('masyarakat.laporan-saya.peninjauan', $laporan) }}"
                            enctype="multipart/form-data"
                            class="space-y-4"
                            x-data="{ submitting: false }"
                            @submit="submitting = true"
                        >
                            @csrf

                            <x-textarea
                                label="Alasan Peninjauan Ulang"
                                name="alasan_peninjauan"
                                rows="4"
                                placeholder="Jelaskan alasan keberatan atau kondisi lapangan terbaru..."
                                required
                            />

                            <div>
                                <label for="bukti_peninjauan" class="block text-xs font-semibold text-ink mb-1.5">
                                    Foto Bukti Baru (Opsional, JPG/PNG maks. 5 MB)
                                </label>
                                <input
                                    id="bukti_peninjauan"
                                    name="bukti_peninjauan"
                                    type="file"
                                    accept="image/jpeg,image/png"
                                    class="w-full text-sm text-ink file:mr-4 file:rounded-full file:border-0 file:bg-primary-light/80 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary-light"
                                />
                                @error('bukti_peninjauan')
                                    <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <x-button type="submit" variant="primary" size="md" icon="rotate-ccw" class="w-full" x-bind:disabled="submitting">
                                <span x-show="!submitting">Ajukan Peninjauan Ulang</span>
                                <span x-show="submitting" x-cloak>Mengirim Peninjauan...</span>
                            </x-button>
                        </form>
                    @else
                        <div class="space-y-4">
                            <div class="p-3.5 rounded-2xl bg-primary-softer/80 ring-1 ring-primary/[0.08] text-xs text-ink-soft leading-relaxed">
                                {{ $peninjauan['reason_blocked'] }}
                            </div>

                            @if ($peninjauan['already_submitted'] && filled($laporan->alasan_peninjauan))
                                <div class="p-3.5 rounded-2xl bg-white ring-1 ring-primary/[0.08] text-xs space-y-1.5">
                                    <p class="font-bold text-primary uppercase tracking-[0.06em]">Alasan yang Anda Kirim</p>
                                    <p class="text-ink leading-relaxed">{{ $laporan->alasan_peninjauan }}</p>
                                </div>
                            @endif

                            <x-button type="button" variant="outline" size="md" icon="rotate-ccw" class="w-full" disabled>
                                {{ $peninjauan['already_submitted'] ? 'Peninjauan Ulang Sudah Diajukan' : 'Peninjauan Ulang Tidak Tersedia' }}
                            </x-button>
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
        document.addEventListener('DOMContentLoaded', () => initMasyarakatDetailMap());
        document.addEventListener('livewire:navigated', () => initMasyarakatDetailMap());

        function initMasyarakatDetailMap() {
            const container = document.getElementById('masyarakat-laporan-map');
            if (!container || typeof L === 'undefined') return;
            if (container._leafletMap) container._leafletMap.remove();

            const lat = {{ (float) $laporan->latitude }};
            const lng = {{ (float) $laporan->longitude }};

            const map = L.map(container).setView([lat, lng], 16);
            container._leafletMap = map;

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            L.marker([lat, lng]).addTo(map).bindPopup(@json($laporan->nomor_laporan . ' — ' . $laporan->judul)).openPopup();
        }
    </script>
@endpush
