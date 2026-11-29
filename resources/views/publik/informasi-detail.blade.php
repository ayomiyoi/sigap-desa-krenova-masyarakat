@extends('layouts.app')

@section('title', $berita->judul.' — Informasi Desa SIGAP')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-5" data-gsap="fade-up">
            <x-button :href="route('publik.informasi')" variant="outline" size="sm" icon="arrow-left">
                Kembali ke Informasi Desa
            </x-button>
        </div>

        <x-card data-gsap="fade-up">
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <x-badge tone="primary">{{ ucfirst($berita->tipe) }}</x-badge>
                <span class="text-xs text-ink-soft tabular-nums">
                    Dipublikasikan {{ $berita->published_at?->translatedFormat('d F Y, H:i') }}
                </span>
            </div>

            <h1 class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest text-ink leading-tight">
                {{ $berita->judul }}
            </h1>

            @if ($berita->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($berita->foto))
                <div class="mt-5 overflow-hidden rounded-2xl ring-1 ring-primary/[0.06]">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($berita->foto) }}" alt="{{ $berita->judul }}" class="w-full max-h-[380px] object-cover">
                </div>
            @endif

            @if ($berita->ringkasan)
                <p class="mt-4 text-base text-ink-soft leading-relaxed border-l-4 border-secondary pl-4">
                    {{ $berita->ringkasan }}
                </p>
            @endif

            <div class="mt-6 pt-6 border-t border-primary/[0.06] text-sm text-ink leading-relaxed whitespace-pre-line">
                {{ $berita->isi }}
            </div>
        </x-card>
    </div>
@endsection
