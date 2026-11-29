@extends('layouts.kades')

@section('title', 'Detail Laporan ' . $laporan->nomor_laporan . ' — Kepala Desa')
@section('page-title', 'Detail Laporan: ' . $laporan->nomor_laporan)
@section('page-subtitle', $laporan->judul)

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    @php
        use App\Enums\LaporanStatus;
        use Illuminate\Support\Facades\Storage;
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('kades.laporan.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Daftar Laporan
            </x-button>

            <x-badge :status="$laporan->status" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Kolom Kiri: Detail Laporan, Pelapor (Non-NIK), Bukti RT, Foto, Timeline --}}
            <div class="lg:col-span-7 space-y-5">
                <x-card title="Informasi Laporan Masalah" subtitle="Data laporan dan verifikasi lapangan dari Ketua RT">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nomor Laporan</dt>
                            <dd class="font-mono font-bold text-ink">{{ $laporan->nomor_laporan }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Kategori &amp; Prioritas</dt>
                            <dd class="flex items-center gap-2">
                                <span class="font-semibold text-ink">{{ $laporan->kategori?->nama ?? '-' }}</span>
                                <x-badge :tone="$laporan->prioritas === 'tinggi' ? 'danger' : ($laporan->prioritas === 'sedang' ? 'warning' : 'neutral')">
                                    Prioritas {{ ucfirst($laporan->prioritas) }}
                                </x-badge>
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Pelapor &amp; Wilayah</dt>
                            <dd class="font-medium text-ink">{{ $laporan->user?->name ?? 'Warga' }} · {{ $laporan->rt?->nama ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Lokasi</dt>
                            <dd class="text-ink text-right">{{ $laporan->alamat_lokasi ?? '-' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 space-y-3">
                        <div>
                            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-1">Deskripsi Permasalahan</p>
                            <p class="text-sm text-ink leading-relaxed">{{ $laporan->deskripsi }}</p>
                        </div>

                        @if ($laporan->catatan_rt)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/80 ring-1 ring-primary/[0.08] text-xs space-y-1">
                                <p class="font-bold text-primary uppercase tracking-[0.06em]">Catatan Verifikasi RT</p>
                                <p class="text-ink">{{ $laporan->catatan_rt }}</p>
                            </div>
                        @endif

                        @if ($laporan->catatan_kades)
                            <div class="p-3.5 rounded-2xl bg-secondary-light/60 ring-1 ring-primary/[0.08] text-xs space-y-1">
                                <p class="font-bold text-primary-dark uppercase tracking-[0.06em]">Keputusan / Instruksi Kepala Desa</p>
                                <p class="text-ink">{{ $laporan->catatan_kades }}</p>
                                @if ($laporan->instruksi_penanggung_jawab)
                                    <p class="text-ink-soft pt-1">
                                        Penanggung Jawab: <strong>{{ $laporan->instruksi_penanggung_jawab }}</strong> · Target: <strong>{{ $laporan->instruksi_target_selesai?->format('d M Y') ?? '-' }}</strong>
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if ($laporan->foto && Storage::disk('public')->exists($laporan->foto))
                            <div>
                                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-1.5">Foto Bukti Lapangan</p>
                                <img src="{{ Storage::disk('public')->url($laporan->foto) }}" alt="Foto Bukti {{ $laporan->nomor_laporan }}" class="rounded-2xl max-h-72 object-cover ring-1 ring-primary/[0.08]">
                            </div>
                        @endif
                    </div>
                </x-card>

                <x-card title="Timeline Riwayat &amp; Audit Aktivitas" subtitle="Kronologi keputusan serta pembaruan status laporan">
                    <div class="space-y-3 text-xs">
                        <div class="p-3 rounded-xl bg-primary-softer/60 flex items-center justify-between gap-2">
                            <span class="font-semibold text-ink">Laporan dikirim warga</span>
                            <span class="font-mono text-ink-soft">{{ $laporan->created_at?->format('d M Y H:i') }}</span>
                        </div>

                        @foreach ($logs as $log)
                            <div class="p-3 rounded-xl bg-white ring-1 ring-primary/[0.06] space-y-0.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink">{{ $log->description }}</span>
                                    <span class="font-mono text-ink-muted">{{ $log->created_at?->format('d M Y H:i') }}</span>
                                </div>
                                <p class="text-ink-soft">Oleh: {{ $log->causer?->name ?? 'Sistem' }}</p>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            </div>

            {{-- Kolom Kanan: Mini Peta Leaflet + Panel Keputusan Kades --}}
            <div class="lg:col-span-5 space-y-5">
                <x-card title="Titik Lokasi GIS" subtitle="Koordinat laporan {{ $laporan->latitude }}, {{ $laporan->longitude }}">
                    <div id="kades-detail-map" class="w-full h-56 rounded-2xl overflow-hidden ring-1 ring-primary/[0.1]"></div>
                </x-card>

                @if ($laporan->status === LaporanStatus::DIAJUKAN_KE_KADES)
                    <x-card title="Keputusan Kepala Desa" subtitle="Setujui laporan dengan instruksi penanganan atau tolak dengan alasan jelas">
                        <form method="POST" action="{{ route('kades.laporan.approve', $laporan) }}" class="space-y-3.5 pb-5 border-b border-primary/[0.08]">
                            @csrf
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-primary">Setujui &amp; Beri Instruksi</p>

                            <div>
                                <label class="block text-xs font-semibold text-ink mb-1">Penanggung Jawab</label>
                                <select name="instruksi_penanggung_jawab" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm">
                                    <option value="Ketua RT" @selected(old('instruksi_penanggung_jawab') === 'Ketua RT')>Ketua RT</option>
                                    <option value="Tim Desa" @selected(old('instruksi_penanggung_jawab') === 'Tim Desa')>Tim Desa</option>
                                    <option value="Vendor" @selected(old('instruksi_penanggung_jawab') === 'Vendor')>Vendor</option>
                                </select>
                            </div>

                            <x-input label="Target Selesai" name="instruksi_target_selesai" type="date" :value="old('instruksi_target_selesai', now()->addDays(7)->toDateString())" required />
                            <x-textarea label="Instruksi Penanganan (min. 20 karakter)" name="catatan_kades" rows="3" placeholder="Tuliskan arahan kerja dan koordinasi lapangan..." required />

                            <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full">
                                Setujui &amp; Beri Instruksi
                            </x-button>
                        </form>

                        <form method="POST" action="{{ route('kades.laporan.reject', $laporan) }}" class="space-y-3 pt-4">
                            @csrf
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-danger">Tolak Pengajuan</p>
                            <x-textarea label="Alasan Penolakan (min. 20 karakter)" name="catatan_kades" rows="2" placeholder="Jelaskan alasan penolakan agar dapat ditindaklanjuti..." required />
                            <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full">
                                Tolak Laporan
                            </x-button>
                        </form>
                    </x-card>
                @elseif ($laporan->status === LaporanStatus::SELESAI_RT)
                    <x-card title="Validasi Penyelesaian" subtitle="RT melaporkan penanganan telah selesai; verifikasi dan tutup laporan">
                        <form method="POST" action="{{ route('kades.laporan.validasi', $laporan) }}" class="space-y-4">
                            @csrf
                            <label class="inline-flex items-start gap-2.5 text-xs text-ink cursor-pointer">
                                <input type="checkbox" name="konfirmasi" value="1" class="mt-0.5 rounded border-primary/30 text-primary" required>
                                <span>Saya telah memverifikasi bukti penyelesaian laporan di lapangan.</span>
                            </label>
                            <x-textarea label="Catatan Validasi (Opsional)" name="catatan_validasi" rows="2" placeholder="Tambahkan catatan penutup bila diperlukan..." />
                            <x-button type="submit" variant="primary" size="md" icon="shield-check" class="w-full">
                                Validasi Penyelesaian
                            </x-button>
                        </form>
                    </x-card>
                @else
                    <x-card title="Status Penanganan" subtitle="Tidak ada aksi keputusan langsung pada status ini">
                        <p class="text-xs text-ink-soft leading-relaxed">
                            Laporan saat ini berstatus <strong>{{ $laporan->status->label() }}</strong>.
                            Tombol persetujuan hanya aktif saat laporan berstatus <em>Diajukan ke Kepala Desa</em>, sedangkan validasi aktif saat status <em>Selesai oleh RT</em>.
                        </p>
                    </x-card>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => initKadesDetailMap());
        document.addEventListener('livewire:navigated', () => initKadesDetailMap());

        function initKadesDetailMap() {
            const container = document.getElementById('kades-detail-map');
            if (!container || typeof L === 'undefined') return;
            if (container._leafletMap) container._leafletMap.remove();

            const lat = {{ (float) $laporan->latitude }};
            const lng = {{ (float) $laporan->longitude }};

            const map = L.map(container).setView([lat, lng], 16);
            container._leafletMap = map;

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            L.marker([lat, lng]).addTo(map).bindPopup(@json($laporan->nomor_laporan . ' — ' . $laporan->judul));
        }
    </script>
@endpush
