@extends('layouts.app')

@section('title', 'Informasi & Berita Desa — SIGAP')

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8" data-gsap="fade-up">
            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">KABAR DESA</p>
            <h1 class="font-heading text-[28px] font-extrabold tracking-tightest text-ink mt-1">Informasi Desa</h1>
            <p class="text-sm text-ink-soft mt-1">Berita resmi, pengumuman warga, dan agenda kegiatan pemerintah desa.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-8 space-y-5" data-gsap="fade-up">
                @if ($berita->isEmpty())
                    <x-card>
                        <x-empty-state icon="newspaper" title="Belum ada berita terbit" description="Berita resmi desa yang dipublikasikan akan tampil di daftar ini." />
                    </x-card>
                @else
                    @foreach ($berita as $item)
                        <x-card :interactive="true">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <x-badge tone="primary">Berita</x-badge>
                                <span class="text-xs text-ink-muted tabular-nums">{{ $item->published_at?->translatedFormat('d M Y') }}</span>
                            </div>
                            <h2 class="font-heading text-lg font-bold tracking-tightest text-ink">
                                <a href="{{ route('publik.informasi.detail', $item->slug) }}" class="hover:text-primary transition-colors">
                                    {{ $item->judul }}
                                </a>
                            </h2>
                            <p class="text-sm text-ink-soft mt-2 leading-relaxed">
                                {{ $item->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags($item->isi), 160) }}
                            </p>
                            <div class="mt-4 pt-3 border-t border-primary/[0.06]">
                                <a href="{{ route('publik.informasi.detail', $item->slug) }}" class="group text-sm font-semibold text-primary hover:text-primary-dark inline-flex items-center gap-1.5">
                                    <span>Baca selengkapnya</span>
                                    <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-0.5"></i>
                                </a>
                            </div>
                        </x-card>
                    @endforeach

                    <div class="pt-2">{{ $berita->links() }}</div>
                @endif
            </div>

            <div class="lg:col-span-4 space-y-5" data-gsap="fade-up">
                <x-card title="Pengumuman" subtitle="Informasi penting desa">
                    @if ($pengumuman->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada pengumuman aktif.</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($pengumuman as $p)
                                <li class="pb-3 border-b border-primary/[0.06] last:border-0 last:pb-0">
                                    <a href="{{ route('publik.informasi.detail', $p->slug) }}" class="block text-sm font-semibold text-ink hover:text-primary transition-colors">
                                        {{ $p->judul }}
                                    </a>
                                    <span class="text-xs text-ink-muted tabular-nums">{{ $p->published_at?->translatedFormat('d M Y') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                <x-card title="Agenda Kegiatan" subtitle="Jadwal kegiatan mendatang">
                    @if ($agenda->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada agenda terjadwal.</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($agenda as $a)
                                <li class="pb-3 border-b border-primary/[0.06] last:border-0 last:pb-0">
                                    <a href="{{ route('publik.informasi.detail', $a->slug) }}" class="block text-sm font-semibold text-ink hover:text-primary transition-colors">
                                        {{ $a->judul }}
                                    </a>
                                    <span class="text-xs text-ink-muted tabular-nums">{{ $a->published_at?->translatedFormat('d M Y') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection
