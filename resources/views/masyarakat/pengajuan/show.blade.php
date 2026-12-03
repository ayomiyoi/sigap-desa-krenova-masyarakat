@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Detail Pengajuan ' . $nomorPengajuan . ' — SIGAP')
@section('page-title', 'Detail Pengajuan Surat')
@section('page-subtitle', $surat->jenis?->nama ?? 'Pengajuan Surat')

@php
    use App\Enums\SuratStatus;
@endphp

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('masyarakat.pengajuan.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Status Pengajuan
            </x-button>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($surat->status === SuratStatus::DRAFT)
                    <x-button :href="route('masyarakat.pengajuan.edit', $surat)" :navigate="true" variant="primary" size="md" icon="pencil">
                        Perbaiki &amp; Kirim Ulang
                    </x-button>
                @endif

                @if ($surat->status === SuratStatus::DITERBITKAN)
                    <x-button :href="route('masyarakat.pengajuan.pdf', $surat)" variant="primary" size="md" icon="download">
                        Unduh PDF Resmi
                    </x-button>
                @endif
            </div>
        </div>

        @if ($surat->status === SuratStatus::DRAFT && filled($surat->catatan_kades ?? $surat->catatan_rt))
            <div class="p-4 rounded-2xl bg-warning/10 ring-1 ring-warning/25 text-xs text-ink flex items-start justify-between gap-4">
                <div class="space-y-1">
                    <p class="font-bold text-warning uppercase tracking-[0.06em]">Perlu Perbaikan</p>
                    <p class="text-ink leading-relaxed">{{ $surat->catatan_kades ?: $surat->catatan_rt }}</p>
                </div>
                <x-button :href="route('masyarakat.pengajuan.edit', $surat)" :navigate="true" variant="primary" size="sm" icon="pencil" class="shrink-0">
                    Perbaiki
                </x-button>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Kolom Kiri: Info Status, Data Pemohon, Data Formulir, Berkas Terunggah --}}
            <div class="lg:col-span-7 space-y-5">
                <x-card title="Ringkasan Pengajuan" subtitle="Informasi status dan nomor pengajuan surat">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Status Saat Ini</dt>
                            <dd><x-badge :status="$surat->status" /></dd>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nomor Pengajuan</dt>
                            <dd class="font-mono font-semibold text-ink">{{ $nomorPengajuan }}</dd>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nomor Surat Resmi</dt>
                            <dd class="font-mono font-semibold text-ink text-right break-words">{{ $surat->nomor_surat ?? 'Diterbitkan setelah disetujui' }}</dd>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Tanggal Pengajuan</dt>
                            <dd class="text-ink tabular-nums">{{ ($surat->tanggal_pengajuan ?? $surat->created_at)?->format('d M Y H:i') }}</dd>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-2">
                            <dt class="text-ink-soft">Wilayah RT</dt>
                            <dd class="font-medium text-ink">{{ $surat->rt?->nama ?? '-' }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card title="Data Pemohon &amp; Isian Surat" subtitle="Rincian data yang Anda kirimkan">
                    <div class="space-y-4">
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
                            <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                                <dt class="text-ink-soft">Alamat</dt>
                                <dd class="text-ink text-right">{{ $pemohon['alamat'] }}</dd>
                            </div>
                        </dl>

                        @if (count($dataTerkirim) > 0)
                            <div class="divide-y divide-primary/[0.06] rounded-2xl ring-1 ring-primary/[0.06] bg-primary-softer/40">
                                @foreach ($dataTerkirim as $row)
                                    <div class="px-4 py-2.5 flex items-start justify-between gap-4 text-sm">
                                        <span class="text-ink-soft">{{ $row['label'] }}</span>
                                        <span class="font-semibold text-ink text-right">{{ $row['value'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-card>

                <x-card title="Berkas Persyaratan Terunggah" subtitle="Dokumen persyaratan yang tersimpan aman">
                    @if (count($berkasList) === 0)
                        <p class="text-xs text-ink-soft">Tidak ada berkas persyaratan terunggah.</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($berkasList as $idx => $file)
                                <div class="p-3.5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.06] flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-ink truncate">{{ $file['persyaratan'] ?? 'Dokumen Persyaratan' }}</p>
                                        <p class="text-xs text-ink-soft truncate">{{ $file['original_name'] ?? 'berkas' }}</p>
                                    </div>
                                    <x-button :href="route('masyarakat.pengajuan.berkas', ['surat' => $surat, 'index' => $idx])" variant="outline" size="sm" icon="download">
                                        Unduh
                                    </x-button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>

            {{-- Kolom Kanan: Riwayat Status & Dokumen Resmi --}}
            <div class="lg:col-span-5 space-y-5">
                <x-card title="Dokumen Surat Resmi" subtitle="Tersedia setelah pengajuan disetujui dan diterbitkan Kepala Desa">
                    @if ($surat->status === SuratStatus::DITERBITKAN)
                        <div class="space-y-4">
                            <div class="p-4 rounded-2xl bg-success/10 ring-1 ring-success/20 text-xs text-ink space-y-1">
                                <p class="font-bold text-success">Surat Resmi Telah Terbit</p>
                                <p class="text-ink-soft">
                                    Nomor Surat: <strong class="font-mono text-ink">{{ $surat->nomor_surat }}</strong>.
                                    Dokumen PDF sudah dilengkapi tanda tangan dan QR verifikasi keaslian.
                                </p>
                            </div>
                            <x-button :href="route('masyarakat.pengajuan.pdf', $surat)" variant="primary" size="md" icon="download" class="w-full">
                                Unduh Surat Resmi (PDF)
                            </x-button>
                        </div>
                    @else
                        <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] text-xs text-ink-soft leading-relaxed">
                            Tombol unduh PDF resmi akan aktif secara otomatis setelah surat berstatus <strong>Diterbitkan</strong>.
                        </div>
                    @endif
                </x-card>

                <x-card title="Riwayat Status Pengajuan" subtitle="Catatan verifikasi dari Ketua RT dan Kepala Desa">
                    <ol class="relative border-s border-primary/15 ml-2.5 space-y-4">
                        @foreach ($riwayatStatus as $row)
                            <li class="ms-5">
                                <span class="absolute -start-2 mt-1 w-4 h-4 rounded-full bg-white ring-2 ring-primary flex items-center justify-center">
                                    <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                </span>
                                <div class="p-3.5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.06] space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <x-badge :tone="$row['tone']">{{ $row['status_label'] }}</x-badge>
                                        <span class="text-[11px] font-mono text-ink-soft tabular-nums">
                                            {{ $row['waktu']?->format('d M Y H:i') ?? '-' }}
                                        </span>
                                    </div>
                                    <p class="text-xs font-semibold text-ink">{{ $row['judul'] }}</p>
                                    @if ($row['catatan'])
                                        <p class="text-xs text-ink-soft bg-white/80 rounded-xl px-3 py-2 ring-1 ring-primary/[0.06]">
                                            {{ $row['catatan'] }}
                                        </p>
                                    @endif
                                    <p class="text-[11px] text-ink-muted">Oleh: {{ $row['oleh'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </x-card>
            </div>
        </div>
    </div>
@endsection
