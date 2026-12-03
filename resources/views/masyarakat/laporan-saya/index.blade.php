@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Laporan Saya — SIGAP')
@section('page-title', 'Laporan Saya')
@section('page-subtitle', 'Pantau status dan riwayat laporan Anda')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs text-ink-soft">Menampilkan laporan yang pernah Anda ajukan beserta status terbarunya.</p>
            </div>
            <x-button :href="route('masyarakat.laporan.create')" :navigate="true" variant="primary" size="md" icon="plus">
                Buat Laporan Baru
            </x-button>
        </div>

        <x-card title="Daftar Laporan" subtitle="Laporan milik akun Anda">
            <form method="GET" action="{{ route('masyarakat.laporan-saya.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
                <div class="w-full sm:w-52">
                    <x-select label="Status Laporan" name="status">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="w-full sm:w-52">
                    <x-select label="Kategori Laporan" name="kategori_id">
                        <option value="">Semua Kategori</option>
                        @foreach ($kategoriList as $kategori)
                            <option value="{{ $kategori->id }}" @selected((string) request('kategori_id') === (string) $kategori->id)>{{ $kategori->nama }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="w-full sm:min-w-[220px] sm:flex-1">
                    <x-input label="Cari Laporan" name="q" :value="request('q')" placeholder="Nomor tiket, judul, atau kata kunci" />
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <x-button type="submit" variant="primary" size="md" icon="search" class="flex-1 sm:flex-none">Filter</x-button>
                    @if (request()->hasAny(['status', 'kategori_id', 'q']))
                        <x-button :href="route('masyarakat.laporan-saya.index')" :navigate="true" variant="ghost" size="md" icon="rotate-ccw" class="flex-1 sm:flex-none">Reset</x-button>
                    @endif
                </div>
            </form>

            @forelse ($laporanList as $laporan)
                <div class="py-4 first:pt-0 last:pb-0 border-b border-primary/[0.06] last:border-b-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('masyarakat.laporan-saya.show', $laporan) }}" wire:navigate class="font-heading font-bold text-ink truncate hover:text-primary transition-colors block">
                            {{ $laporan->judul }}
                        </a>
                        <p class="text-xs text-ink-soft mt-1 tabular-nums">
                            <span class="font-mono font-semibold text-primary">{{ $laporan->nomor_laporan }}</span>
                            · {{ $laporan->kategori?->nama ?? '-' }}
                            · {{ $laporan->rt?->nama ?? '-' }}
                            · {{ $laporan->created_at?->format('d M Y') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <x-badge :status="$laporan->status" />
                        <x-button :href="route('masyarakat.laporan-saya.show', $laporan)" :navigate="true" variant="outline" size="sm" icon="eye">
                            Detail
                        </x-button>
                    </div>
                </div>
            @empty
                <x-empty-state
                    icon="clipboard-list"
                    title="Belum Ada Laporan"
                    description="Tidak ada laporan yang cocok dengan filter atau Anda belum membuat laporan."
                />
            @endforelse

            @if ($laporanList->hasPages())
                <div class="mt-5 pt-4 border-t border-primary/[0.06]">
                    {{ $laporanList->links() }}
                </div>
            @endif
        </x-card>
    </div>
@endsection
