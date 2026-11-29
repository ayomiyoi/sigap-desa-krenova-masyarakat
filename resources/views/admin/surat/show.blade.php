@extends('layouts.admin')

@section('title', 'Detail Surat — Admin SIGAP')
@section('page-title', 'Detail Dokumen Surat')
@section('page-subtitle', 'Informasi pengajuan surat, penomoran otomatis, dan pratinjau dokumen PDF resmi DomPDF')

@section('content')
    @php
        $pemohonData = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
        $extraIsian = collect($surat->data_isian ?? [])->except(['_pemohon']);
        $fieldLabels = collect($surat->jenis?->effectiveFormFields() ?? [])->pluck('label', 'key')->all();
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('admin.surat.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Arsip Surat
            </x-button>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-button :href="route('admin.surat.preview', $surat)" target="_blank" variant="secondary" size="md" icon="external-link">
                    Buka PDF di Tab Baru
                </x-button>

                <form method="POST" action="{{ route('admin.surat.generate', $surat) }}">
                    @csrf
                    <x-button type="submit" variant="primary" size="md" icon="printer">
                        {{ $surat->file_pdf ? 'Generate Ulang PDF' : 'Generate & Simpan PDF' }}
                    </x-button>
                </form>

                @if ($surat->file_pdf)
                    <x-button :href="route('admin.surat.download', $surat)" variant="outline" size="md" icon="download">
                        Unduh PDF
                    </x-button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-5 space-y-5">
                <x-card title="Metadata Surat" subtitle="Ringkasan status pengajuan dan nomor register">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nomor Surat</dt>
                            <dd class="font-mono font-semibold text-ink tabular-nums">{{ $surat->nomor_surat ?? 'Belum digenerate' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Jenis Layanan</dt>
                            <dd class="font-semibold text-ink text-right">{{ $surat->jenis?->nama ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Status</dt>
                            <dd><x-badge :status="$surat->status" /></dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Pemohon</dt>
                            <dd class="font-semibold text-ink">{{ $pemohonData['nama'] ?? $surat->user?->name ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Wilayah RT</dt>
                            <dd class="text-ink">{{ $surat->rt?->nama ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2">
                            <dt class="text-ink-soft">Berkas PDF</dt>
                            <dd class="font-mono text-xs text-ink-soft">{{ $surat->file_pdf ?? 'Belum disimpan ke arsip' }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card title="Data Isian &amp; Biodata Pemohon" subtitle="Data yang dikirim dari formulir untuk diperiksa">
                    @if ($surat->user?->warga || ! empty($pemohonData))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5 p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] text-sm">
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.08em] font-bold text-primary/55">Nama Warga</p>
                                <p class="font-semibold text-ink mt-0.5">{{ $pemohonData['nama'] ?? $surat->user?->warga?->nama_lengkap ?? $surat->user?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.08em] font-bold text-primary/55">NIK</p>
                                <p class="font-mono text-ink mt-0.5">{{ $pemohonData['nik'] ?? $surat->user?->warga?->nik ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.08em] font-bold text-primary/55">Pekerjaan</p>
                                <p class="text-ink mt-0.5">{{ $pemohonData['pekerjaan'] ?? $surat->user?->warga?->pekerjaan ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.08em] font-bold text-primary/55">Alamat</p>
                                <p class="text-ink mt-0.5">{{ $pemohonData['alamat'] ?? $surat->user?->warga?->alamat ?? '-' }}</p>
                            </div>
                        </div>
                    @endif

                    @if ($extraIsian->isNotEmpty())
                        <div class="space-y-2.5">
                            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">Data Formulir Terkirim</p>
                            <div class="divide-y divide-primary/[0.06] rounded-2xl ring-1 ring-primary/[0.06] bg-white/70">
                                @foreach ($extraIsian as $key => $val)
                                    <div class="px-4 py-2.5 flex justify-between gap-4 text-sm">
                                        <span class="text-ink-soft">{{ $fieldLabels[$key] ?? ucwords(str_replace('_', ' ', (string) $key)) }}</span>
                                        <span class="font-medium text-ink text-right">{{ is_scalar($val) && trim((string) $val) !== '' ? (string) $val : '-' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-ink-soft">Tidak ada data isian tambahan pada pengajuan ini.</p>
                    @endif
                </x-card>
            </div>

            <div class="lg:col-span-7">
                <x-card title="Pratinjau PDF Real Asli (DomPDF)" subtitle="Tampilan dokumen resmi sesuai hasil render DomPDF">
                    <div class="rounded-xl overflow-hidden ring-1 ring-primary/[0.12] bg-canvas">
                        <iframe
                            src="{{ route('admin.surat.preview', $surat) }}"
                            title="Pratinjau PDF Surat #{{ $surat->id }}"
                            class="w-full h-[640px] bg-white"
                        ></iframe>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
@endsection
