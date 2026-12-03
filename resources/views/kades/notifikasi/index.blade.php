@extends('layouts.kades')

@section('title', 'Notifikasi — Kepala Desa')
@section('page-title', 'Pusat Notifikasi Kepala Desa')
@section('page-subtitle', 'Pantau pengajuan laporan, surat, serta pemberitahuan terbaru')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap max-w-full p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a
                    href="{{ route('kades.notifikasi.index', ['filter' => 'all']) }}"
                    wire:navigate
                    @if ($filter === 'all') aria-current="page" @endif
                    @class([
                        'px-4 py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $filter === 'all',
                        'text-ink-soft hover:text-primary' => $filter !== 'all',
                    ])
                >
                    Semua
                </a>
                <a
                    href="{{ route('kades.notifikasi.index', ['filter' => 'unread']) }}"
                    wire:navigate
                    @if ($filter === 'unread') aria-current="page" @endif
                    @class([
                        'px-4 py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $filter === 'unread',
                        'text-ink-soft hover:text-primary' => $filter !== 'unread',
                    ])
                >
                    Belum Dibaca
                </a>
            </div>

            <form method="POST" action="{{ route('kades.notifikasi.read-all') }}" class="w-full sm:w-auto">
                @csrf
                <x-button type="submit" variant="outline" size="md" icon="check-check" class="w-full sm:w-auto">
                    Tandai Semua Dibaca
                </x-button>
            </form>
        </div>

        <x-card :flush="true">
            @if ($notifikasi->isEmpty())
                <x-empty-state icon="bell" title="Tidak ada notifikasi" description="Semua pemberitahuan Kepala Desa akan muncul di daftar ini." />
            @else
                <div class="divide-y divide-primary/[0.06]">
                    @foreach ($notifikasi as $item)
                        <div class="px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $item->read_at === null ? 'bg-primary-softer/70' : '' }}">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($item->read_at === null)
                                        <span class="w-2 h-2 rounded-full bg-primary shrink-0"></span>
                                    @endif
                                    <p class="font-semibold text-sm text-ink">{{ $item->judul }}</p>
                                    <span class="text-[11px] text-ink-muted">{{ $item->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="text-xs text-ink-soft">{{ $item->pesan }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($item->url)
                                    <x-button :href="$item->url" :navigate="true" variant="ghost" size="sm" icon="external-link">Buka</x-button>
                                @endif
                                @if ($item->read_at === null)
                                    <form method="POST" action="{{ route('kades.notifikasi.read', $item) }}">
                                        @csrf
                                        <x-button type="submit" variant="secondary" size="sm" icon="check">Tandai Dibaca</x-button>
                                    </form>
                                @else
                                    <x-badge tone="neutral">Dibaca</x-badge>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($notifikasi->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $notifikasi->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
