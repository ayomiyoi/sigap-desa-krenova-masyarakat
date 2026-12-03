@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Arsip Surat — SIGAP')
@section('page-title', 'Arsip Surat')
@section('page-subtitle', 'Riwayat surat resmi yang sudah diterbitkan dan siap diunduh ulang')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            @include('masyarakat.surat._subnav')
        </div>

        <x-card title="Arsip Surat Terbit" subtitle="Cari dan unduh ulang surat resmi yang telah disetujui Kepala Desa">
            <form method="GET" action="{{ route('masyarakat.arsip.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
                <div class="w-full sm:w-52">
                    <x-select label="Jenis Surat" name="jenis_surat_id">
                        <option value="">Semua Jenis</option>
                        @foreach ($jenisList as $jenis)
                            <option value="{{ $jenis->id }}" @selected((string) request('jenis_surat_id') === (string) $jenis->id)>{{ $jenis->nama }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="w-full sm:w-36">
                    <x-select label="Tahun Terbit" name="tahun">
                        <option value="">Semua Tahun</option>
                        @foreach ($availableYears as $tahun)
                            <option value="{{ $tahun }}" @selected((string) request('tahun') === (string) $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="w-full sm:min-w-[220px] sm:flex-1">
                    <x-input label="Cari Arsip" name="q" :value="request('q')" placeholder="Nomor surat atau nama surat..." />
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <x-button type="submit" variant="primary" size="md" icon="search" class="flex-1 sm:flex-none">Filter</x-button>
                    @if (request()->hasAny(['jenis_surat_id', 'tahun', 'q']))
                        <x-button :href="route('masyarakat.arsip.index')" :navigate="true" variant="ghost" size="md" icon="rotate-ccw" class="flex-1 sm:flex-none">Reset</x-button>
                    @endif
                </div>
            </form>

            @forelse ($arsipList as $surat)
                <div class="py-4 first:pt-0 last:pb-0 border-b border-primary/[0.06] last:border-b-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('masyarakat.pengajuan.show', $surat) }}" wire:navigate class="font-heading font-bold text-ink hover:text-primary transition-colors block truncate">
                            {{ $surat->jenis?->nama ?? 'Surat Resmi' }}
                        </a>
                        <p class="text-xs text-ink-soft mt-1 tabular-nums">
                            <span class="font-mono font-semibold text-primary">{{ $surat->nomor_surat ?? '-' }}</span>
                            · Terbit {{ ($surat->tanggal_terbit ?? $surat->created_at)?->format('d M Y') }}
                            · {{ $surat->rt?->nama ?? '-' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <x-badge :status="$surat->status" />
                        <x-button :href="route('masyarakat.pengajuan.show', $surat)" :navigate="true" variant="outline" size="sm" icon="eye">
                            Detail
                        </x-button>
                        <x-button :href="route('masyarakat.pengajuan.pdf', $surat)" variant="primary" size="sm" icon="download">
                            Unduh PDF
                        </x-button>
                    </div>
                </div>
            @empty
                <x-empty-state
                    icon="archive"
                    title="Belum Ada Arsip Surat"
                    description="Surat yang sudah diterbitkan oleh desa akan otomatis tersimpan di arsip ini."
                />
            @endforelse

            @if ($arsipList->hasPages())
                <div class="mt-5 pt-4 border-t border-primary/[0.06]">
                    {{ $arsipList->links() }}
                </div>
            @endif
        </x-card>
    </div>
@endsection
