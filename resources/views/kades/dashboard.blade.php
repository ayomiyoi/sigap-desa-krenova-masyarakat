@extends('layouts.kades')

@section('title', 'Dashboard Kepala Desa — SIGAP')
@section('page-title', 'Dashboard Kepala Desa')
@section('page-subtitle', 'Ringkasan pengajuan laporan, persetujuan surat digital, dan kondisi wilayah desa')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Hero Panel Gradient --}}
        <div class="rounded-[22px] bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-6 sm:p-8 shadow-green flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold uppercase tracking-[0.08em]">
                    <i data-lucide="crown" class="w-3.5 h-3.5"></i>
                    <span>Panel Pimpinan Desa</span>
                </div>
                <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tightest">
                    {{ $sapaan }}, Bapak/Ibu Kepala Desa
                </h2>
                <p class="text-sm text-white/85 leading-relaxed">
                    Saat ini terdapat <strong class="tabular-nums">{{ number_format($stats['menunggu_keputusan']) }} laporan</strong> menunggu instruksi dan
                    <strong class="tabular-nums">{{ number_format($stats['surat_menunggu']) }} surat</strong> menunggu persetujuan di {{ pengaturan('nama_desa', 'Desa Contoh') }}.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-button :href="route('kades.laporan.index')" :navigate="true" variant="secondary" size="md" icon="clipboard-check">
                    Tinjau Laporan
                </x-button>
                <x-button :href="route('kades.surat.index')" :navigate="true" variant="outline" size="md" icon="file-signature" class="bg-white/95 border-0">
                    Persetujuan Surat
                </x-button>
            </div>
        </div>

        {{-- 4 Stat Cards (1 Hero Full Hijau + 3 Putih dengan Sparkline SVG) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            {{-- Card Hero Hijau: Menunggu Keputusan --}}
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-6 shadow-green transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-white/15 flex items-center justify-center">
                        <i data-lucide="clock-alert" class="w-5 h-5 text-white"></i>
                    </div>
                    <x-sparkline :values="[1, 2, 1, 3, 2, 4, max($stats['menunggu_keputusan'], 1)]" tone="white" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">MENUNGGU KEPUTUSAN</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums">{{ number_format($stats['menunggu_keputusan']) }}</p>
                    <span class="text-xs text-white/80">Dari RT</span>
                </div>
            </div>

            {{-- Card 2: Total Laporan --}}
            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center">
                        <i data-lucide="map-pin" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[2, 3, 4, 3, 5, 4, max($stats['total_laporan'], 1)]" tone="primary" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">TOTAL LAPORAN</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($stats['total_laporan']) }}</p>
                    <span class="text-xs text-ink-soft tabular-nums">{{ number_format($stats['total_penduduk']) }} Penduduk</span>
                </div>
            </div>

            {{-- Card 3: Dalam Penanganan --}}
            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-info/10 text-info flex items-center justify-center">
                        <i data-lucide="wrench" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[1, 1, 2, 2, 3, 2, max($stats['dalam_penanganan'], 1)]" tone="info" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">DALAM PENANGANAN</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($stats['dalam_penanganan']) }}</p>
                    <span class="text-xs text-ink-soft">Diinstruksikan</span>
                </div>
            </div>

            {{-- Card 4: Selesai --}}
            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-success/10 text-success flex items-center justify-center">
                        <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[1, 2, 2, 3, 3, 4, max($stats['selesai'], 1)]" tone="success" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">SELESAI DIVALIDASI</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($stats['selesai']) }}</p>
                    <span class="text-xs text-ink-soft tabular-nums">{{ number_format($stats['total_surat']) }} Total Surat</span>
                </div>
            </div>
        </div>

        {{-- Chart Tren 7 Hari + Chart Kategori --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7">
                <x-card title="Tren Laporan 7 Hari Terakhir" subtitle="Agregasi harian laporan yang masuk dari wilayah desa">
                    <x-slot:actions>
                        <x-badge tone="primary">7 HARI</x-badge>
                    </x-slot:actions>

                    <div class="h-48 flex items-end justify-between gap-3 pt-6 px-1">
                        @foreach ($chartLaporan as $bar)
                            <div class="group relative flex-1 flex flex-col items-center gap-2 h-full justify-end">
                                <span class="opacity-0 group-hover:opacity-100 transition-opacity -top-1 absolute px-2 py-0.5 rounded-full bg-primary-dark text-white text-[10.5px] font-bold tabular-nums shadow-soft pointer-events-none whitespace-nowrap">
                                    {{ $bar['val'] }} laporan
                                </span>
                                <div
                                    style="height: {{ $bar['pct'] }}%"
                                    class="w-full max-w-[36px] rounded-t-xl bg-gradient-to-t from-primary to-primary-soft/80 group-hover:from-primary-mid group-hover:to-secondary transition-all duration-200"
                                ></div>
                                <span class="text-[11px] font-medium text-ink-soft">{{ $bar['day'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            </div>

            <div class="lg:col-span-5">
                <x-card title="Distribusi Kategori Laporan" subtitle="Rekap aspirasi berdasarkan kategori masalah">
                    @if ($chartKategori->isEmpty())
                        <x-empty-state icon="pie-chart" title="Belum ada data kategori" description="Distribusi kategori tampil otomatis setelah laporan masuk." />
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                            <div class="max-h-44 flex items-center justify-center">
                                <canvas id="kades-kategori-chart" class="max-h-40"></canvas>
                            </div>
                            <div class="space-y-2 text-xs">
                                @foreach ($chartKategori as $row)
                                    <div class="flex items-center justify-between gap-2 py-1 border-b border-primary/[0.06] last:border-b-0">
                                        <span class="font-medium text-ink truncate">{{ $row->kategori?->nama ?? 'Lainnya' }}</span>
                                        <span class="font-mono font-bold text-primary tabular-nums">{{ number_format((int) $row->total) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </x-card>
            </div>
        </div>

        {{-- Tabel Pengajuan dari RT & Surat Menunggu Persetujuan --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-6">
                <x-card title="Pengajuan dari RT" subtitle="5 laporan terbaru berstatus menunggu keputusan Kades" :flush="true">
                    <x-slot:actions>
                        <x-button :href="route('kades.laporan.index')" :navigate="true" variant="ghost" size="sm" iconEnd="arrow-right">Semua</x-button>
                    </x-slot:actions>

                    @if ($laporanTerbaru->isEmpty())
                        <x-empty-state icon="check-circle" title="Semua pengajuan telah diproses" description="Tidak ada laporan yang menunggu keputusan saat ini." />
                    @else
                        <div class="divide-y divide-primary/[0.06]">
                            @foreach ($laporanTerbaru as $lap)
                                <div class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-primary-light/30 transition-colors">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-ink truncate">{{ $lap->judul }}</p>
                                        <p class="text-xs text-ink-soft mt-0.5">
                                            <span class="font-mono">{{ $lap->nomor_laporan }}</span> · {{ $lap->rt?->nama ?? '-' }} · {{ $lap->kategori?->nama ?? '-' }}
                                        </p>
                                    </div>
                                    <x-button :href="route('kades.laporan.show', $lap)" :navigate="true" variant="secondary" size="sm">Review</x-button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>

            <div class="lg:col-span-6">
                <x-card title="Surat Menunggu Persetujuan" subtitle="5 pengajuan surat terbaru dari RT untuk disetujui" :flush="true">
                    <x-slot:actions>
                        <x-button :href="route('kades.surat.index')" :navigate="true" variant="ghost" size="sm" iconEnd="arrow-right">Semua</x-button>
                    </x-slot:actions>

                    @if ($suratMenunggu->isEmpty())
                        <x-empty-state icon="file-check" title="Antrean surat bersih" description="Belum ada surat berstatus menunggu persetujuan Kepala Desa." />
                    @else
                        <div class="divide-y divide-primary/[0.06]">
                            @foreach ($suratMenunggu as $srt)
                                <div class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-primary-light/30 transition-colors">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-ink truncate">{{ $srt->jenis?->nama ?? 'Surat Keterangan' }}</p>
                                        <p class="text-xs text-ink-soft mt-0.5">
                                            {{ $srt->user?->name ?? '-' }} · {{ $srt->rt?->nama ?? '-' }} · {{ $srt->tanggal_pengajuan?->format('d M Y') }}
                                        </p>
                                    </div>
                                    <x-button :href="route('kades.surat.show', $srt)" :navigate="true" variant="secondary" size="sm">Review</x-button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>

        {{-- Quick Action Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <x-card :interactive="true">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">ANALITIK WILAYAH</p>
                        <h3 class="font-heading text-base font-bold tracking-tightest text-ink mt-1">Lihat Statistik Desa</h3>
                        <p class="text-xs text-ink-soft mt-1">Rekap tren laporan, demografi penduduk, dan layanan surat per periode.</p>
                    </div>
                    <x-button :href="route('kades.statistik.index')" :navigate="true" variant="primary" size="md" iconEnd="arrow-right">
                        Lihat Statistik
                    </x-button>
                </div>
            </x-card>

            <x-card :interactive="true">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">MONITORING LAPORAN</p>
                        <h3 class="font-heading text-base font-bold tracking-tightest text-ink mt-1">Lihat Semua Laporan</h3>
                        <p class="text-xs text-ink-soft mt-1">Pantau laporan menunggu keputusan, progres lapangan, hingga peta sebaran desa.</p>
                    </div>
                    <x-button :href="route('kades.laporan.index', ['tab' => 'semua'])" :navigate="true" variant="outline" size="md" iconEnd="arrow-right">
                        Semua Laporan
                    </x-button>
                </div>
            </x-card>
        </div>
    </div>
@endsection

@push('scripts')
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => initKadesDashboardChart());
        document.addEventListener('livewire:navigated', () => initKadesDashboardChart());

        function initKadesDashboardChart() {
            const canvas = document.getElementById('kades-kategori-chart');
            if (!canvas || typeof Chart === 'undefined') return;
            if (canvas._chartInstance) canvas._chartInstance.destroy();

            const labels = @json($chartKategori->map(fn ($r) => $r->kategori?->nama ?? 'Lainnya')->values());
            const totals = @json($chartKategori->map(fn ($r) => (int) $r->total)->values());
            if (!labels.length) return;

            canvas._chartInstance = new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: totals,
                        backgroundColor: ['#1B5E3B', '#2C7A52', '#3D9668', '#A7C957', '#0F3D26'],
                        borderWidth: 0,
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '64%',
                    plugins: { legend: { display: false } }
                }
            });
        }
    </script>
@endpush
