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

            <select name="jenis_surat_id" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Jenis Surat</option>
                @foreach ($jenisList as $jenis)
                    <option value="{{ $jenis->id }}" @selected((string) request('jenis_surat_id') === (string) $jenis->id)>{{ $jenis->nama }}</option>
                @endforeach
            </select>

            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Tanggal mulai">
            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Tanggal selesai">

            <x-button type="submit" variant="secondary" size="md" icon="filter" class="w-full sm:w-auto">Filter</x-button>
            @if (request()->hasAny(['jenis_surat_id', 'tanggal_dari', 'tanggal_sampai']))
                <x-button :href="route('kades.surat.index', ['tab' => $activeTab])" :navigate="true" variant="ghost" size="md" class="w-full sm:w-auto">Reset</x-button>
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
                <div class="table-scroll hidden xl:block overflow-x-auto" tabindex="0" role="region" aria-label="Tabel surat, geser horizontal untuk melihat kolom lainnya">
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

                <div class="xl:hidden divide-y divide-primary/[0.06]">
                    @foreach ($surat as $item)
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm text-ink">{{ $item->jenis?->nama ?? '-' }}</p>
                                    <p class="font-mono text-[11px] text-ink-soft mt-0.5 tabular-nums">{{ $item->nomor_surat ?? 'Belum diterbitkan' }}</p>
                                </div>
                                <x-badge :status="$item->status" />
                            </div>

                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft">
                                <span class="font-medium text-ink">{{ $item->user?->name ?? '-' }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <span>{{ $item->rt?->nama ?? '-' }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <span class="tabular-nums">{{ $item->tanggal_pengajuan?->format('d M Y') }}</span>
                            </div>

                            <div class="flex flex-wrap gap-2 pt-1">
                                <x-button :href="route('kades.surat.show', $item)" :navigate="true" variant="secondary" size="sm" icon="eye" class="flex-1">Review</x-button>
                                @if ($item->file_pdf)
                                    <x-button :href="route('kades.surat.download', $item)" variant="outline" size="sm" icon="download">PDF</x-button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($surat->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $surat->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
