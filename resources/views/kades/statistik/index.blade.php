@extends('layouts.kades')

@section('title', 'Statistik Desa — Kepala Desa')
@section('page-title', 'Statistik &amp; Analitik Desa')
@section('page-subtitle', 'Rekap kinerja penanganan laporan, demografi kependudukan, dan pelayanan surat digital')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap max-w-full p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                @foreach ([7 => '7 Hari', 30 => '30 Hari', 90 => '90 Hari'] as $pVal => $pLabel)
                    <a
                        href="{{ route('kades.statistik.index', ['periode' => $pVal]) }}"
                        wire:navigate
                        @if ($periode === $pVal) aria-current="page" @endif
                        @class([
                            'px-4 py-2 rounded-full text-xs font-semibold transition-all',
                            'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $periode === $pVal,
                            'text-ink-soft hover:text-primary' => $periode !== $pVal,
                        ])
                    >
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>

            <x-button :href="route('kades.statistik.export', ['periode' => $periode])" variant="outline" size="md" icon="download" class="w-full sm:w-auto">
                Ekspor Rekap CSV
            </x-button>
        </div>

        {{-- Ringkasan Angka Utama --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-6 shadow-green">
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">TOTAL LAPORAN</p>
                <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums mt-1">{{ number_format($laporanTotal) }}</p>
            </div>
            <x-card title="Penduduk Aktif" subtitle="Total warga terdata">
                <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalPenduduk) }}</p>
            </x-card>
            <x-card title="Layanan Surat" subtitle="Total permohonan surat">
                <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($suratTotal) }}</p>
            </x-card>
        </div>

        {{-- Chart Tren Periode --}}
        <x-card title="Tren Laporan &amp; Surat ({{ $periode }} Hari Terakhir)" subtitle="Perbandingan aktivitas aspirasi dan persuratan harian">
            <div class="h-64">
                <canvas id="kades-statistik-tren"></canvas>
            </div>
        </x-card>

        {{-- Rincian Laporan, Kependudukan, & Surat --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <x-card title="Statistik Laporan" subtitle="Distribusi per status dan kategori">
                <div class="space-y-4">
                    <div class="space-y-1.5 text-xs">
                        @foreach ($laporanByStatus as $row)
                            <div class="flex items-center justify-between py-1 border-b border-primary/[0.06] last:border-b-0">
                                <x-badge :status="$row['status']" />
                                <span class="font-mono font-bold text-ink tabular-nums">{{ $row['total'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-primary/[0.08] space-y-1.5 text-xs">
                        <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">Per Kategori</p>
                        @foreach ($laporanByKategori as $kat)
                            <div class="flex items-center justify-between py-1">
                                <span class="text-ink">{{ $kat->nama }}</span>
                                <span class="font-mono font-bold text-primary tabular-nums">{{ $kat->laporan_count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-card>

            <x-card title="Statistik Kependudukan" subtitle="Per wilayah RT, gender, dan kelompok umur">
                <div class="space-y-4 text-xs">
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach ($genderStats as $label => $total)
                            <div class="p-3 rounded-xl bg-primary-softer/70 text-center">
                                <p class="text-ink-soft">{{ $label }}</p>
                                <p class="font-mono text-lg font-bold text-ink tabular-nums">{{ $total }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-1.5 pt-2 border-t border-primary/[0.08]">
                        <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">Per Wilayah RT</p>
                        @foreach ($pendudukByRt as $rt)
                            <div class="flex items-center justify-between py-1">
                                <span class="text-ink">{{ $rt->nama }}</span>
                                <span class="font-mono font-bold text-primary tabular-nums">{{ $rt->warga_count }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-3 gap-1.5 pt-2 border-t border-primary/[0.08]">
                        @foreach ($ageGroups as $bucket => $count)
                            <div class="p-2 rounded-lg bg-primary-softer/50 text-center">
                                <span class="text-ink-soft block">{{ $bucket }}</span>
                                <span class="font-mono font-bold text-ink tabular-nums">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-card>

            <x-card title="Statistik Surat" subtitle="Distribusi per status dan jenis layanan">
                <div class="space-y-4">
                    <div class="space-y-1.5 text-xs">
                        @foreach ($suratByStatus as $row)
                            <div class="flex items-center justify-between py-1 border-b border-primary/[0.06] last:border-b-0">
                                <x-badge :status="$row['status']" />
                                <span class="font-mono font-bold text-ink tabular-nums">{{ $row['total'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-primary/[0.08] space-y-1.5 text-xs">
                        <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">Per Jenis Surat</p>
                        @foreach ($suratByJenis as $jenis)
                            <div class="flex items-center justify-between py-1">
                                <span class="text-ink truncate">{{ $jenis->nama }}</span>
                                <span class="font-mono font-bold text-primary tabular-nums">{{ $jenis->surat_count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-card>
        </div>
    </div>
@endsection

@push('scripts')
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => initKadesStatistikChart());
        document.addEventListener('livewire:navigated', () => initKadesStatistikChart());

        function initKadesStatistikChart() {
            const canvas = document.getElementById('kades-statistik-tren');
            if (!canvas || typeof Chart === 'undefined') return;
            if (canvas._chartInstance) canvas._chartInstance.destroy();

            canvas._chartInstance = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: @json($trendLabels),
                    datasets: [
                        {
                            label: 'Laporan Warga',
                            data: @json($trendLaporan),
                            borderColor: '#1B5E3B',
                            backgroundColor: 'rgba(27, 94, 59, 0.12)',
                            fill: true,
                            tension: 0.35,
                        },
                        {
                            label: 'Pengajuan Surat',
                            data: @json($trendSurat),
                            borderColor: '#A7C957',
                            backgroundColor: 'rgba(167, 201, 87, 0.15)',
                            fill: true,
                            tension: 0.35,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }
    </script>
@endpush
