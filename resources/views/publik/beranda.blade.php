@extends('layouts.app')

@section('title', 'SIGAP — Desa Terhubung, Masyarakat Terlayani')

@section('content')
    {{-- Hero Panel (rounded-[22px] + Layered Depth) --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-6 lg:pt-8">
        <div class="rounded-[22px] bg-white/80 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.06] shadow-soft p-6 sm:p-10 lg:p-12" data-gsap="fade-up">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <x-badge tone="primary">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                        <span>{{ $desa?->nama ?? config('sigap.identitas.nama_desa', 'Sistem Informasi Desa') }}</span>
                    </x-badge>

                    <h1 class="font-heading text-[28px] sm:text-[34px] lg:text-[42px] font-extrabold tracking-tightest text-ink leading-[1.12]">
                        Desa
                        <span class="bg-gradient-to-r from-primary-mid via-primary to-primary-dark bg-clip-text text-transparent">Terhubung,</span>
                        <br>
                        Masyarakat Terlayani.
                    </h1>

                    <p class="text-sm sm:text-base text-ink-soft leading-relaxed max-w-2xl">
                        Platform digital terpadu untuk menyampaikan aspirasi berbasis peta wilayah (GIS), mengelola kependudukan, dan mengajukan pelayanan surat administrasi desa secara transparan.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <x-button :href="route('publik.peta')" variant="primary" size="lg" icon="map">
                            Jelajahi Peta Desa
                        </x-button>
                        <x-button :href="route('publik.laporan')" variant="outline" size="lg" iconEnd="arrow-right">
                            Pantau Laporan Publik
                        </x-button>
                    </div>
                </div>

                {{-- Stat Cards (1 Hero Full Hijau + 1 Secondary Accent + Portal Card) --}}
                <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white shadow-green p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div class="w-10 h-10 rounded-[14px] bg-white/15 ring-1 ring-white/20 flex items-center justify-center">
                                <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                            </div>
                            <x-sparkline :values="[3, 5, 6, 9, 8, 12, max($totalLaporan, 2)]" tone="light" />
                        </div>
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">ASPIRASI WARGA</p>
                        <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums mt-1">{{ number_format($totalLaporan) }}</p>
                    </div>

                    <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.03] shadow-soft p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div class="w-10 h-10 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center">
                                <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                            </div>
                            <x-sparkline :values="[2, 4, 4, 7, 8, 10, max($laporanSelesai, 2)]" tone="secondary" />
                        </div>
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">TUNTAS DIVALIDASI</p>
                        <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink mt-1">{{ number_format($laporanSelesai) }}</p>
                    </div>

                    <div class="sm:col-span-2 rounded-2xl bg-primary-softer/90 ring-1 ring-primary/[0.08] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                        <div class="min-w-0">
                            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">AKSES LAYANAN</p>
                            <h3 class="font-heading text-sm font-bold text-ink mt-0.5">Layanan Warga & Surat Digital</h3>
                            <p class="text-xs text-ink-soft mt-0.5">Masuk dengan akun warga atau Google OAuth.</p>
                        </div>
                        <x-button :href="route('login')" variant="primary" size="sm" iconEnd="arrow-right" class="w-full sm:w-auto shrink-0">
                            Masuk
                        </x-button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Tiga Modul Utama SIGAP --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-10">
        <div class="mb-5" data-gsap="fade-up">
            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">MODUL UTAMA</p>
            <h2 class="font-heading text-2xl font-extrabold tracking-tightest text-ink mt-1">Tiga Layanan Inti Desa</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <x-card :interactive="true" data-gsap="fade-up">
                <div class="w-11 h-11 rounded-[14px] bg-primary-light/80 text-primary flex items-center justify-center mb-4">
                    <i data-lucide="map-pin" class="w-5 h-5"></i>
                </div>
                <h3 class="font-heading text-base font-bold tracking-tightest text-ink">Pelaporan Masalah GIS</h3>
                <p class="text-sm text-ink-soft mt-2 leading-relaxed">
                    Laporkan kerusakan infrastruktur langsung dari titik koordinat peta, diverifikasi RT hingga validasi Kepala Desa.
                </p>
            </x-card>

            <x-card :interactive="true" data-gsap="fade-up">
                <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center mb-4">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
                <h3 class="font-heading text-base font-bold tracking-tightest text-ink">Manajemen Masyarakat</h3>
                <p class="text-sm text-ink-soft mt-2 leading-relaxed">
                    Pendataan penduduk dan kartu keluarga berbasis RT/RW dengan perlindungan enkripsi data pribadi NIK dan nomor KK.
                </p>
            </x-card>

            <x-card :interactive="true" data-gsap="fade-up">
                <div class="w-11 h-11 rounded-[14px] bg-primary-light/80 text-primary flex items-center justify-center mb-4">
                    <i data-lucide="file-text" class="w-5 h-5"></i>
                </div>
                <h3 class="font-heading text-base font-bold tracking-tightest text-ink">Pelayanan Surat Digital</h3>
                <p class="text-sm text-ink-soft mt-2 leading-relaxed">
                    Ajukan surat keterangan secara daring dengan persetujuan berjenjang RT dan Kepala Desa serta unduh dokumen PDF siap cetak.
                </p>
            </x-card>
        </div>
    </section>

    {{-- Berita & Informasi Desa Terbaru --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-5" data-gsap="fade-up">
            <div>
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">PUBLIKASI</p>
                <h2 class="font-heading text-2xl font-extrabold tracking-tightest text-ink mt-1">Informasi & Agenda Desa</h2>
            </div>
            <x-button :href="route('publik.informasi')" variant="outline" size="sm" iconEnd="arrow-right">
                Lihat Semua
            </x-button>
        </div>

        @if ($beritaTerbaru->isEmpty())
            <x-card data-gsap="fade-up">
                <x-empty-state
                    icon="newspaper"
                    title="Belum ada informasi dipublikasikan"
                    description="Berita, pengumuman, dan agenda desa akan muncul di halaman ini."
                />
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach ($beritaTerbaru as $item)
                    <x-card :interactive="true" class="flex flex-col justify-between h-full" data-gsap="fade-up">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <x-badge tone="primary">{{ ucfirst($item->tipe) }}</x-badge>
                                <span class="text-xs text-ink-muted tabular-nums">{{ $item->published_at?->translatedFormat('d M Y') }}</span>
                            </div>
                            <h3 class="font-heading text-base font-bold tracking-tightest text-ink line-clamp-2">
                                <a href="{{ route('publik.informasi.detail', $item->slug) }}" class="hover:text-primary transition-colors">
                                    {{ $item->judul }}
                                </a>
                            </h3>
                            <p class="text-sm text-ink-soft mt-2 line-clamp-3 leading-relaxed">
                                {{ $item->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags($item->isi), 120) }}
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-primary/[0.06]">
                            <a href="{{ route('publik.informasi.detail', $item->slug) }}" class="group text-sm font-semibold text-primary hover:text-primary-dark inline-flex items-center gap-1.5">
                                <span>Baca selengkapnya</span>
                                <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-0.5"></i>
                            </a>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </section>
@endsection
