@extends('layouts.kades')

@section('title', 'Informasi Desa — Kepala Desa')
@section('page-title', 'Informasi &amp; Pengumuman Desa (Read-Only)')
@section('page-subtitle', 'Pantau berita, pengumuman, dan agenda desa yang telah dipublikasikan ke masyarakat')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        <div class="inline-flex flex-wrap p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
            @foreach (['' => 'Semua', 'berita' => 'Berita', 'pengumuman' => 'Pengumuman', 'agenda' => 'Agenda'] as $k => $label)
                <a
                    href="{{ route('kades.informasi.index', $k !== '' ? ['tipe' => $k] : []) }}"
                    wire:navigate
                    @class([
                        'px-4 py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $tipe === $k,
                        'text-ink-soft hover:text-primary' => $tipe !== $k,
                    ])
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($berita->isEmpty())
            <x-card>
                <x-empty-state icon="newspaper" title="Belum ada informasi terbit" description="Berita atau pengumuman terbit dari Admin akan tampil di halaman ini." />
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($berita as $item)
                    <x-card :interactive="true">
                        @if ($item->foto && Storage::disk('public')->exists($item->foto))
                            <img src="{{ Storage::disk('public')->url($item->foto) }}" alt="{{ $item->judul }}" class="w-full h-36 object-cover rounded-xl mb-3 ring-1 ring-primary/[0.06]">
                        @endif
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <x-badge tone="primary">{{ ucfirst($item->tipe) }}</x-badge>
                            <span class="text-[11px] text-ink-soft">{{ $item->published_at?->format('d M Y') }}</span>
                        </div>
                        <h3 class="font-heading text-base font-bold tracking-tightest text-ink line-clamp-2">{{ $item->judul }}</h3>
                        <p class="text-xs text-ink-soft mt-1.5 line-clamp-3">{{ $item->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags((string) $item->isi), 120) }}</p>

                        <div class="mt-4 pt-3 border-t border-primary/[0.06] flex justify-end">
                            <x-button :href="route('publik.informasi.detail', $item->slug)" target="_blank" variant="outline" size="sm" icon="external-link">
                                Buka di Portal Publik
                            </x-button>
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if ($berita->hasPages())
                <div>{{ $berita->links() }}</div>
            @endif
        @endif
    </div>
@endsection
