@extends('layouts.guest')

@section('title', 'Verifikasi Dokumen Surat — SIGAP')

@section('content')
    @if (! $valid || ! $surat)
        <div class="text-center space-y-4">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-danger/10 text-danger flex items-center justify-center">
                <i data-lucide="shield-alert" class="w-7 h-7"></i>
            </div>
            <div>
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-danger">VERIFIKASI GAGAL</p>
                <h1 class="font-heading text-xl font-extrabold tracking-tightest text-ink mt-1">Surat tidak ditemukan</h1>
                <p class="text-sm text-ink-soft mt-1.5">
                    Token QR tidak terdaftar atau dokumen surat belum berstatus diterbitkan resmi.
                </p>
            </div>
        </div>
    @else
        <div class="space-y-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">VERIFIKASI DOKUMEN RESMI</p>
                    <h1 class="font-heading text-xl font-extrabold tracking-tightest text-ink mt-1">Keaslian Surat Terverifikasi</h1>
                </div>
                <x-badge tone="success">SAH</x-badge>
            </div>

            <div class="rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] p-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-3">
                    <span class="text-ink-soft">Nomor Surat</span>
                    <span class="font-mono font-bold text-ink tabular-nums text-right">{{ $surat->nomor_surat }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-ink-soft">Jenis Layanan</span>
                    <span class="font-semibold text-ink text-right">{{ $surat->jenis?->nama ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-ink-soft">Tanggal Terbit</span>
                    <span class="text-ink text-right">{{ ($surat->tanggal_terbit ?? $surat->updated_at)?->translatedFormat('d F Y') }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-ink-soft">Pemohon</span>
                    <span class="font-semibold text-ink text-right">{{ $maskedName }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-ink-soft">Wilayah RT</span>
                    <span class="text-ink text-right">{{ $surat->rt?->nama ?? '-' }}</span>
                </div>
            </div>

            @if ($multiIpDetected)
                <div class="p-3.5 rounded-2xl bg-warning/10 text-warning ring-1 ring-warning/20 text-xs flex items-start gap-2.5">
                    <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                    <div>
                        Pemberitahuan keamanan: QR ini sebelumnya pernah dipindai dari alamat IP berbeda
                        ({{ $previousIp }}, {{ $previousScanAt?->diffForHumans() }}). Aktivitas telah dicatat dalam log audit sistem.
                    </div>
                </div>
            @endif

            <p class="text-[11px] text-ink-soft text-center">
                Diterbitkan oleh Pemerintah {{ pengaturan('nama_desa', 'Desa Contoh') }}.
            </p>
        </div>
    @endif
@endsection
