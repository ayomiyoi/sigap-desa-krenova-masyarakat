@extends('layouts.kades')

@section('title', 'Persetujuan Surat — Kepala Desa')
@section('page-title', 'Persetujuan &amp; Penerbitan Surat')
@section('page-subtitle', 'Tinjau pengajuan surat warga, setujui, dan terbitkan PDF resmi dengan TTD & QR Verifikasi')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="inline-flex flex-wrap p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
            @php
                $tabs = [
                    'menunggu' => 'Menunggu Persetujuan',
                    'disetujui' => 'Disetujui',
                    'diterbitkan' => 'Diterbitkan',
                    'ditolak' => 'Ditolak',
                    'semua' => 'Semua',
                ];
            @endphp
            @foreach ($tabs as $tKey => $tLabel)
                <a
                    href="{{ route('kades.surat.index', ['tab' => $tKey]) }}"
                    wire:navigate
                    @class([
                        'px-4 py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $activeTab === $tKey,
                        'text-ink-soft hover:text-primary' => $activeTab !== $tKey,
                    ])
                >
                    {{ $tLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('kades.surat.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <select name="jenis_surat_id" class="h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink">
                <option value="">Semua Jenis Surat</option>
                @foreach ($jenisList as $jenis)
                    <option value="{{ $jenis->id }}" @selected((string) request('jenis_surat_id') === (string) $jenis->id)>{{ $jenis->nama }}</option>
                @endforeach
            </select>

            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink" aria-label="Tanggal mulai">
            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink" aria-label="Tanggal selesai">

            <x-button type="submit" variant="secondary" size="md" icon="filter">Filter</x-button>
            @if (request()->hasAny(['jenis_surat_id', 'tanggal_dari', 'tanggal_sampai']))
                <x-button :href="route('kades.surat.index', ['tab' => $activeTab])" :navigate="true" variant="ghost" size="md">Reset</x-button>
            @endif
        </form>

        <x-card :flush="true">
            @if ($surat->isEmpty())
                <x-empty-state
                    icon="file-text"
                    title="Belum ada pengajuan surat di kategori ini"
                    description="Pilih tab lain atau tunggu pengajuan baru dari warga dan RT."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Nomor Surat</th>
                                <th class="px-6 py-3.5">Jenis Surat</th>
                                <th class="px-6 py-3.5">Pemohon &amp; RT</th>
                                <th class="px-6 py-3.5">Tanggal</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($surat as $item)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-ink tabular-nums">
                                        {{ $item->nomor_surat ?? 'Belum diterbitkan' }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-ink">{{ $item->jenis?->nama ?? '-' }}</td>
                                    <td class="px-6 py-4 text-xs">
                                        <div class="font-semibold text-ink">{{ $item->user?->name ?? '-' }}</div>
                                        <div class="text-ink-soft">{{ $item->rt?->nama ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ $item->tanggal_pengajuan?->format('d M Y') }}</td>
                                    <td class="px-6 py-4"><x-badge :status="$item->status" /></td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-button :href="route('kades.surat.show', $item)" :navigate="true" variant="secondary" size="sm" icon="eye">Review</x-button>
                                            @if ($item->file_pdf)
                                                <x-button :href="route('kades.surat.download', $item)" variant="outline" size="sm" icon="download">PDF</x-button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($surat->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $surat->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
