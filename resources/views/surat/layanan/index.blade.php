@extends('layouts.app')

@section('title', 'Layanan Surat Mandiri — SIGAP')

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        {{-- Hero Header Layanan Surat --}}
        <div class="rounded-[22px] bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-6 sm:p-8 shadow-green flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">PELAYANAN ADMINISTRASI DIGITAL</p>
                <h1 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tightest">Layanan Surat &amp; Pratinjau PDF Live</h1>
                <p class="text-sm text-white/85 leading-relaxed">
                    Pilih jenis surat di bawah ini, isi formulir sesuai kebutuhan, periksa hasil pratinjau dokumen PDF DomPDF secara langsung saat mengetik, lalu kirim pengajuan ke pemerintah desa.
                </p>
            </div>
            @if (auth()->user()?->hasRole('admin'))
                <x-button :href="route('admin.jenis-surat.index')" variant="secondary" size="md" icon="file-pen-line">
                    Kelola Template PDF (Admin)
                </x-button>
            @endif
        </div>

        {{-- Katalog Layanan Surat Tersedia --}}
        <section class="space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-heading text-lg font-bold tracking-tightest text-ink">1. Pilih Layanan Surat</h2>
                    <p class="text-xs text-ink-soft">Klik tombol ajukan untuk mengisi formulir dan melihat pratinjau PDF DomPDF asli secara live</p>
                </div>
            </div>

            @if ($jenisAktif->isEmpty())
                <x-card>
                    <x-empty-state
                        icon="file-text"
                        title="Belum ada layanan surat aktif"
                        description="Admin desa belum mengaktifkan template jenis surat."
                    />
                </x-card>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($jenisAktif as $item)
                        <x-card :interactive="true">
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div class="w-11 h-11 rounded-[14px] bg-primary-light/85 text-primary flex items-center justify-center shrink-0">
                                    <i data-lucide="file-text" class="w-5 h-5"></i>
                                </div>
                                @if ($item->kode_klasifikasi)
                                    <x-badge tone="primary">Kode {{ $item->kode_klasifikasi }}</x-badge>
                                @endif
                            </div>

                            <h3 class="font-heading text-base font-bold tracking-tightest text-ink">{{ $item->nama }}</h3>
                            <p class="text-xs text-ink-soft mt-1.5 line-clamp-2 min-h-[32px]">
                                {{ $item->deskripsi ?: 'Pengajuan surat keterangan resmi desa dengan pratinjau PDF live.' }}
                            </p>

                            <div class="mt-4 pt-3 border-t border-primary/[0.06] flex flex-wrap items-center justify-between gap-2.5">
                                <span class="text-[11px] text-ink-soft tabular-nums min-w-0">
                                    {{ count($item->effectiveFormFields()) }} kolom isian · {{ count($item->persyaratan ?? []) }} syarat
                                </span>
                                <x-button :href="route('surat.layanan.create', $item)" variant="primary" size="sm" iconEnd="arrow-right" class="shrink-0">
                                    Isi Form
                                </x-button>
                            </div>
                        </x-card>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Daftar Pengajuan yang Sudah Dikirim untuk Dicek --}}
        <section class="space-y-4">
            <div>
                <h2 class="font-heading text-lg font-bold tracking-tightest text-ink">2. Riwayat &amp; Pemeriksaan Surat Terkirim</h2>
                <p class="text-xs text-ink-soft">Klik tombol <strong>Cek Data &amp; PDF</strong> untuk memeriksa data yang sudah dikirim beserta tampilan PDF DomPDF aslinya</p>
            </div>

            <x-card :flush="true">
                @if ($riwayatSurat->isEmpty())
                    <x-empty-state
                        icon="archive"
                        title="Belum ada pengajuan surat terkirim"
                        description="Surat yang telah Anda kirim dari formulir di atas akan muncul di sini beserta pratinjau PDF resminya."
                    />
                @else
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                    <th class="px-6 py-3.5">Jenis Surat</th>
                                    <th class="px-6 py-3.5">Pemohon &amp; Wilayah</th>
                                    <th class="px-6 py-3.5">Ringkasan Data Terkirim</th>
                                    <th class="px-6 py-3.5">Status</th>
                                    <th class="px-6 py-3.5 text-right">Periksa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-primary/[0.06] text-sm">
                                @foreach ($riwayatSurat as $surat)
                                    @php
                                        $pemohonArr = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
                                        $ringkasIsian = collect($surat->data_isian ?? [])
                                            ->except(['_pemohon'])
                                            ->filter(fn ($v) => is_scalar($v) && trim((string) $v) !== '')
                                            ->take(2)
                                            ->map(fn ($v, $k) => ucwords(str_replace('_', ' ', (string) $k)).': '.(string) $v)
                                            ->implode(' · ');
                                    @endphp
                                    <tr class="hover:bg-primary-light/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-ink">{{ $surat->jenis?->nama ?? '-' }}</div>
                                            <div class="text-xs font-mono text-ink-muted">{{ $surat->nomor_surat ?? 'Menunggu Penomoran' }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-ink">{{ $pemohonArr['nama'] ?? $surat->user?->name ?? '-' }}</div>
                                            <div class="text-xs text-ink-soft">{{ $surat->rt?->nama ?? '-' }} · {{ $surat->tanggal_pengajuan?->format('d M Y H:i') }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-xs text-ink-soft max-w-xs truncate">
                                            {{ $ringkasIsian ?: 'Data standar pemohon' }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <x-badge :status="$surat->status" />
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <x-button :href="route('surat.layanan.show', $surat)" variant="secondary" size="sm" icon="eye">
                                                    Cek Data &amp; PDF
                                                </x-button>
                                                <x-button :href="route('surat.layanan.pdf', $surat)" target="_blank" variant="outline" size="sm" icon="file-search">
                                                    PDF
                                                </x-button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="md:hidden divide-y divide-primary/[0.06]">
                        @foreach ($riwayatSurat as $surat)
                            @php
                                $pemohonArr = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
                                $ringkasIsian = collect($surat->data_isian ?? [])
                                    ->except(['_pemohon'])
                                    ->filter(fn ($v) => is_scalar($v) && trim((string) $v) !== '')
                                    ->take(2)
                                    ->map(fn ($v, $k) => ucwords(str_replace('_', ' ', (string) $k)).': '.(string) $v)
                                    ->implode(' · ');
                            @endphp
                            <div class="p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-ink">{{ $surat->jenis?->nama ?? '-' }}</p>
                                        <p class="font-mono text-[11px] text-ink-muted mt-0.5">{{ $surat->nomor_surat ?? 'Menunggu Penomoran' }}</p>
                                    </div>
                                    <x-badge :status="$surat->status" />
                                </div>

                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft">
                                    <span class="font-medium text-ink">{{ $pemohonArr['nama'] ?? $surat->user?->name ?? '-' }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span>{{ $surat->rt?->nama ?? '-' }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span class="tabular-nums">{{ $surat->tanggal_pengajuan?->format('d M Y H:i') }}</span>
                                </div>

                                <p class="text-xs text-ink-soft">{{ $ringkasIsian ?: 'Data standar pemohon' }}</p>

                                <div class="flex flex-wrap gap-2 pt-1">
                                    <x-button :href="route('surat.layanan.show', $surat)" variant="secondary" size="sm" icon="eye" class="flex-1">
                                        Cek Data &amp; PDF
                                    </x-button>
                                    <x-button :href="route('surat.layanan.pdf', $surat)" target="_blank" variant="outline" size="sm" icon="file-search">
                                        PDF
                                    </x-button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($riwayatSurat->hasPages())
                        <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $riwayatSurat->links() }}</div>
                    @endif
                @endif
            </x-card>
        </section>
    </div>
@endsection
