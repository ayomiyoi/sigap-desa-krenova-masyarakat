@extends('layouts.app')

@section('title', 'Potensi Desa — SIGAP')

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8" data-gsap="fade-up">
            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">DIREKTORI LOKAL</p>
            <h1 class="font-heading text-[28px] font-extrabold tracking-tightest text-ink mt-1">Potensi & Fasilitas Desa</h1>
            <p class="text-sm text-ink-soft mt-1">Direktori potensi wisata, pelaku UMKM lokal, dan fasilitas umum desa.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5" data-gsap="fade-up">
            <x-card title="Wisata & Budaya" subtitle="{{ $wisata->count() }} lokasi" :interactive="true">
                @if ($wisata->isEmpty())
                    <x-empty-state icon="mountain" title="Belum ada data wisata" description="Data destinasi wisata desa akan ditampilkan di sini." />
                @else
                    <div class="space-y-3">
                        @foreach ($wisata as $item)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-semibold text-sm text-ink">{{ $item->nama }}</p>
                                    <x-badge tone="primary">{{ ucfirst($item->tipe) }}</x-badge>
                                </div>
                                @if ($item->deskripsi)
                                    <p class="text-xs text-ink-soft">{{ $item->deskripsi }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="UMKM & Pertanian" subtitle="{{ $umkm->count() }} usaha" :interactive="true">
                @if ($umkm->isEmpty())
                    <x-empty-state icon="store" title="Belum ada data UMKM" description="Produk unggulan dan usaha warga akan ditampilkan di sini." />
                @else
                    <div class="space-y-3">
                        @foreach ($umkm as $item)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-semibold text-sm text-ink">{{ $item->nama }}</p>
                                    <x-badge tone="success">{{ strtoupper($item->tipe) }}</x-badge>
                                </div>
                                @if ($item->deskripsi)
                                    <p class="text-xs text-ink-soft">{{ $item->deskripsi }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Fasilitas Umum" subtitle="{{ $fasilitas->count() }} fasilitas" :interactive="true">
                @if ($fasilitas->isEmpty())
                    <x-empty-state icon="building-2" title="Belum ada data fasilitas" description="Sekolah, balai desa, dan fasilitas kesehatan akan tampil di sini." />
                @else
                    <div class="space-y-3">
                        @foreach ($fasilitas as $item)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-semibold text-sm text-ink">{{ $item->nama }}</p>
                                    <x-badge tone="primary">{{ ucfirst($item->kategori) }}</x-badge>
                                </div>
                                @if ($item->alamat)
                                    <p class="text-xs text-ink-soft">{{ $item->alamat }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
