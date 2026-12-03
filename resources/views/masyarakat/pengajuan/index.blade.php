@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Status Pengajuan Surat — SIGAP')
@section('page-title', 'Status Pengajuan Surat')
@section('page-subtitle', 'Pantau progres pengajuan surat Anda dan unduh dokumen resmi')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            @include('masyarakat.surat._subnav')
            <x-button :href="route('masyarakat.surat.index')" :navigate="true" variant="primary" size="md" icon="plus">
                Ajukan Surat Baru
            </x-button>
        </div>

        <x-card title="Daftar Pengajuan Surat" subtitle="Pengajuan surat yang pernah Anda kirimkan">
            <form method="GET" action="{{ route('masyarakat.pengajuan.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
                <div class="w-full sm:w-52">
                    <x-select label="Status" name="status">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="w-full sm:w-52">
                    <x-select label="Jenis Surat" name="jenis_surat_id">
                        <option value="">Semua Jenis</option>
                        @foreach ($jenisList as $jenis)
                            <option value="{{ $jenis->id }}" @selected((string) request('jenis_surat_id') === (string) $jenis->id)>{{ $jenis->nama }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="w-full sm:min-w-[220px] sm:flex-1">
                    <x-input label="Cari Pengajuan" name="q" :value="request('q')" placeholder="Nomor pengajuan, nomor surat, atau jenis..." />
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <x-button type="submit" variant="primary" size="md" icon="search" class="flex-1 sm:flex-none">Filter</x-button>
                    @if (request()->hasAny(['status', 'jenis_surat_id', 'q']))
                        <x-button :href="route('masyarakat.pengajuan.index')" :navigate="true" variant="ghost" size="md" icon="rotate-ccw" class="flex-1 sm:flex-none">Reset</x-button>
                    @endif
                </div>
            </form>

            @forelse ($pengajuanList as $item)
                @php
                    $nomorPengajuan = $item->data_isian['_nomor_pengajuan']
                        ?? ('SRT-'.$item->created_at?->format('Ymd').'-'.str_pad((string) $item->id, 4, '0', STR_PAD_LEFT));
                @endphp
                <div class="py-4 first:pt-0 last:pb-0 border-b border-primary/[0.06] last:border-b-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('masyarakat.pengajuan.show', $item) }}" wire:navigate class="font-heading font-bold text-ink hover:text-primary transition-colors block truncate">
                            {{ $item->jenis?->nama ?? 'Pengajuan Surat' }}
                        </a>
                        <p class="text-xs text-ink-soft mt-1 tabular-nums">
                            <span class="font-mono font-semibold text-primary">{{ $nomorPengajuan }}</span>
                            @if ($item->nomor_surat)
                                · No. Surat: <span class="font-mono font-semibold text-ink">{{ $item->nomor_surat }}</span>
                            @endif
                            · {{ $item->rt?->nama ?? '-' }}
                            · {{ $item->tanggal_pengajuan?->format('d M Y') ?? $item->created_at?->format('d M Y') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <x-badge :status="$item->status" />
                        <x-button :href="route('masyarakat.pengajuan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">
                            Detail
                        </x-button>
                        @if ($item->status === \App\Enums\SuratStatus::DITERBITKAN)
                            <x-button :href="route('masyarakat.pengajuan.pdf', $item)" variant="primary" size="sm" icon="download">
                                Unduh PDF
                            </x-button>
                        @endif
                    </div>
                </div>
            @empty
                <x-empty-state
                    icon="file-text"
                    title="Belum Ada Pengajuan Surat"
                    description="Pilih jenis surat di Katalog Surat untuk mulai mengajukan surat administrasi."
                />
            @endforelse

            @if ($pengajuanList->hasPages())
                <div class="mt-5 pt-4 border-t border-primary/[0.06]">
                    {{ $pengajuanList->links() }}
                </div>
            @endif
        </x-card>
    </div>
@endsection
