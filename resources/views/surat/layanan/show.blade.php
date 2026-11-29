@extends('layouts.app')

@section('title', 'Periksa Surat Terkirim — ' . ($surat->jenis?->nama ?? 'Surat'))

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <x-button :href="route('surat.layanan.index')" variant="outline" size="sm" icon="arrow-left">
                    Kembali ke Layanan Surat
                </x-button>
                <h1 class="font-heading text-2xl font-extrabold tracking-tightest text-ink mt-2">
                    {{ $surat->jenis?->nama ?? 'Surat Keterangan' }}
                </h1>
                <p class="text-xs text-ink-soft">
                    Periksa kecocokan data yang telah dikirim bersama pratinjau dokumen PDF DomPDF resmi.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-button :href="route('surat.layanan.pdf', $surat)" target="_blank" variant="secondary" size="md" icon="external-link">
                    Buka PDF Penuh
                </x-button>
                <x-button :href="route('surat.layanan.pdf', ['surat' => $surat, 'download' => 1])" variant="primary" size="md" icon="download">
                    Unduh PDF
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- KOLOM KIRI: Ringkasan Status & Seluruh Data yang Dikirim --}}
            <div class="lg:col-span-5 space-y-5">
                <x-card title="Status Pengajuan" subtitle="Informasi pelacakan pengajuan surat">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Status Saat Ini</dt>
                            <dd><x-badge :status="$surat->status" /></dd>
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nomor Surat</dt>
                            <dd class="font-mono font-semibold text-ink">{{ $surat->nomor_surat ?? 'Belum diterbitkan' }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Tanggal Kirim</dt>
                            <dd class="text-ink">{{ $surat->tanggal_pengajuan?->format('d M Y H:i') ?? $surat->created_at?->format('d M Y H:i') }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2">
                            <dt class="text-ink-soft">Wilayah RT</dt>
                            <dd class="font-medium text-ink">{{ $surat->rt?->nama ?? '-' }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card title="Data Pemohon Terkirim" subtitle="Identitas yang disematkan pada surat">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nama Lengkap</dt>
                            <dd class="font-semibold text-ink text-right">{{ $pemohon['nama'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">NIK</dt>
                            <dd class="font-mono text-ink text-right">{{ $pemohon['nik'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Tempat / Tgl Lahir</dt>
                            <dd class="text-ink text-right">{{ $pemohon['ttl'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Pekerjaan</dt>
                            <dd class="text-ink text-right">{{ $pemohon['pekerjaan'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5">
                            <dt class="text-ink-soft">Alamat</dt>
                            <dd class="text-ink text-right">{{ $pemohon['alamat'] }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card title="Data Formulir yang Dikirim" subtitle="Isian khusus yang Anda masukkan saat pengajuan">
                    @if (empty($dataTerkirim))
                        <p class="text-xs text-ink-soft">Tidak ada kolom tambahan khusus.</p>
                    @else
                        <div class="divide-y divide-primary/[0.06] rounded-2xl ring-1 ring-primary/[0.06] bg-primary-softer/40">
                            @foreach ($dataTerkirim as $row)
                                <div class="px-4 py-2.5 flex items-start justify-between gap-4 text-sm">
                                    <span class="text-ink-soft">{{ $row['label'] }}</span>
                                    <span class="font-semibold text-ink text-right">{{ $row['value'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>

            {{-- KOLOM KANAN: Embedded Real DomPDF Preview --}}
            <div class="lg:col-span-7">
                <x-card title="Pratinjau Dokumen PDF Asli (DomPDF)" subtitle="Tampilan dokumen resmi sesuai hasil render DomPDF dengan data Anda di atas">
                    <div class="rounded-xl overflow-hidden ring-1 ring-primary/[0.12] bg-canvas">
                        <iframe
                            src="{{ route('surat.layanan.pdf', $surat) }}"
                            title="Pratinjau PDF Surat #{{ $surat->id }}"
                            class="w-full h-[680px] bg-white"
                        ></iframe>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
@endsection
