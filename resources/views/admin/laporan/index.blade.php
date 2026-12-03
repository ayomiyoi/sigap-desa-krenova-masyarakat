@extends('layouts.admin')

@section('title', 'Monitoring Laporan — Admin SIGAP')
@section('page-title', 'Monitoring Laporan Masalah')
@section('page-subtitle', 'Pemantauan aspirasi dan pengaduan GIS warga secara read-only sesuai pemisahan wewenang RT/Kades')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.laporan.index') }}" class="flex flex-wrap items-center gap-2.5 w-full xl:w-auto">
                <select name="rt_id" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <option value="">Semua RT</option>
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}" @selected((string) request('rt_id') === (string) $rt->id)>{{ $rt->nama }}</option>
                    @endforeach
                </select>

                <select name="status" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>

                <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Tanggal mulai">
                <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Tanggal selesai">

                <x-button type="submit" variant="secondary" size="md" icon="filter" class="w-full sm:w-auto">Filter</x-button>
                @if (request()->hasAny(['rt_id', 'status', 'tanggal_dari', 'tanggal_sampai']))
                    <x-button :href="route('admin.laporan.index')" :navigate="true" variant="ghost" size="md" class="w-full sm:w-auto">Reset</x-button>
                @endif
            </form>

            <x-button
                :href="route('admin.laporan.export', request()->only(['rt_id', 'status', 'tanggal_dari', 'tanggal_sampai']))"
                variant="primary"
                size="md"
                icon="download"
                class="w-full xl:w-auto"
            >
                Export CSV
            </x-button>
        </div>

        <x-card :flush="true">
            @if ($laporan->isEmpty())
                <x-empty-state icon="clipboard-list" title="Belum ada laporan masuk" description="Laporan warga yang masuk ke sistem akan muncul di sini untuk dipantau." />
            @else
                <div class="table-scroll hidden xl:block overflow-x-auto" tabindex="0" role="region" aria-label="Tabel laporan, geser horizontal untuk melihat kolom lainnya">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Nomor</th>
                                <th class="px-6 py-3.5">Judul Laporan</th>
                                <th class="px-6 py-3.5">Kategori</th>
                                <th class="px-6 py-3.5">RT</th>
                                <th class="px-6 py-3.5">Tanggal</th>
                                <th class="px-6 py-3.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($laporan as $item)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-ink tabular-nums">{{ $item->nomor_laporan }}</td>
                                    <td class="px-6 py-4 font-semibold text-ink">{{ $item->judul }}</td>
                                    <td class="px-6 py-4 text-ink-soft">{{ $item->kategori?->nama ?? '-' }}</td>
                                    <td class="px-6 py-4 text-ink-soft">{{ $item->rt?->nama ?? '-' }}</td>
                                    <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ $item->created_at?->format('d M Y H:i') }}</td>
                                    <td class="px-6 py-4"><x-badge :status="$item->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="xl:hidden divide-y divide-primary/[0.06]">
                    @foreach ($laporan as $item)
                        <div class="p-4 space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-mono text-xs font-semibold text-ink">{{ $item->nomor_laporan }}</p>
                                <x-badge :status="$item->status" />
                            </div>
                            <p class="font-semibold text-sm text-ink">{{ $item->judul }}</p>
                            <p class="text-xs text-ink-soft">{{ $item->kategori?->nama ?? '-' }} · {{ $item->rt?->nama ?? '-' }} · {{ $item->created_at?->format('d M Y') }}</p>
                        </div>
                    @endforeach
                </div>

                @if ($laporan->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $laporan->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
