@extends('layouts.admin')

@section('title', 'Arsip & Layanan Surat — Admin SIGAP')
@section('page-title', 'Monitoring & Arsip Surat')
@section('page-subtitle', 'Pantau pengajuan surat warga, pratinjau, generate nomor & PDF resmi (read-only persetujuan)')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.surat.index') }}" class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <select name="status" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>

                <select name="jenis_surat_id" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <option value="">Semua Jenis Surat</option>
                    @foreach ($jenisList as $j)
                        <option value="{{ $j->id }}" @selected((string) request('jenis_surat_id') === (string) $j->id)>{{ $j->nama }}</option>
                    @endforeach
                </select>

                <select name="rt_id" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <option value="">Semua RT</option>
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}" @selected((string) request('rt_id') === (string) $rt->id)>{{ $rt->nama }}</option>
                    @endforeach
                </select>

                <x-button type="submit" variant="secondary" size="md" icon="filter" class="w-full sm:w-auto">Filter</x-button>
                @if (request()->hasAny(['status', 'jenis_surat_id', 'rt_id']))
                    <x-button :href="route('admin.surat.index')" :navigate="true" variant="ghost" size="md" class="w-full sm:w-auto">Reset</x-button>
                @endif
            </form>

            <x-button :href="route('admin.jenis-surat.index')" :navigate="true" variant="outline" size="md" icon="file-cog" class="w-full lg:w-auto">
                Kelola Jenis &amp; Template Surat
            </x-button>
        </div>

        <x-card :flush="true">
            @if ($surat->isEmpty())
                <x-empty-state
                    icon="file-text"
                    title="Belum ada pengajuan surat"
                    description="Pengajuan surat warga dan arsip dokumen PDF terbit akan tampil di daftar ini."
                />
            @else
                <div class="table-scroll hidden xl:block overflow-x-auto" tabindex="0" role="region" aria-label="Tabel arsip surat, geser horizontal untuk melihat kolom lainnya">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Nomor Surat</th>
                                <th class="px-6 py-3.5">Pemohon</th>
                                <th class="px-6 py-3.5">Jenis Surat</th>
                                <th class="px-6 py-3.5">Wilayah RT</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($surat as $item)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-ink tabular-nums">
                                        {{ $item->nomor_surat ?? 'Belum bernomor' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-ink">{{ $item->user?->name ?? '-' }}</div>
                                        <div class="text-xs text-ink-soft">{{ $item->tanggal_pengajuan?->format('d M Y') }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-ink">{{ $item->jenis?->nama ?? '-' }}</td>
                                    <td class="px-6 py-4 text-ink-soft">{{ $item->rt?->nama ?? '-' }}</td>
                                    <td class="px-6 py-4">
                                        <x-badge :status="$item->status" />
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-button :href="route('admin.surat.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">Detail</x-button>
                                            <x-button :href="route('admin.surat.preview', $item)" target="_blank" variant="secondary" size="sm" icon="file-search">Preview</x-button>
                                            @if ($item->file_pdf)
                                                <x-button :href="route('admin.surat.download', $item)" variant="primary" size="sm" icon="download">Unduh</x-button>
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
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-mono text-xs font-semibold text-ink">{{ $item->nomor_surat ?? 'Belum bernomor' }}</p>
                                    <p class="font-semibold text-sm text-ink mt-0.5">{{ $item->jenis?->nama ?? '-' }}</p>
                                    <p class="text-xs text-ink-soft">{{ $item->user?->name ?? '-' }} · {{ $item->rt?->nama ?? '-' }}</p>
                                </div>
                                <x-badge :status="$item->status" />
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-button :href="route('admin.surat.show', $item)" variant="outline" size="sm" class="flex-1">Detail</x-button>
                                <x-button :href="route('admin.surat.preview', $item)" target="_blank" variant="secondary" size="sm">Preview</x-button>
                                @if ($item->file_pdf)
                                    <x-button :href="route('admin.surat.download', $item)" variant="primary" size="sm">Unduh</x-button>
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
