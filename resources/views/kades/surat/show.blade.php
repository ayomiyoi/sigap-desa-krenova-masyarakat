@extends('layouts.kades')

@section('title', 'Detail Surat #' . $surat->id . ' — Kepala Desa')
@section('page-title', 'Detail Persetujuan Surat')
@section('page-subtitle', ($surat->jenis?->nama ?? 'Surat') . ' · ' . ($surat->nomor_surat ?? 'Draft'))

@section('content')
    @php
        use App\Enums\SuratStatus;
        $pemohonArr = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
        $extraIsian = collect($surat->data_isian ?? [])->except(['_pemohon']);
        $fieldLabels = collect($surat->jenis?->effectiveFormFields() ?? [])->pluck('label', 'key')->all();
        $warga = $surat->user?->warga;
        $maskedNik = $warga ? $warga->masked_nik : (! empty($pemohonArr['nik']) ? '•••• •••• '.substr((string) $pemohonArr['nik'], -4) : '•••• •••• ••••');
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('kades.surat.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Daftar Surat
            </x-button>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-badge :status="$surat->status" />
                @if ($surat->file_pdf)
                    <x-button :href="route('kades.surat.download', $surat)" variant="primary" size="md" icon="download">
                        Unduh PDF Resmi
                    </x-button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Kolom Kiri: Info Surat, Biodata Masked NIK, Data Isian, Persyaratan, Aksi Kades --}}
            <div class="lg:col-span-5 space-y-5">
                <x-card title="Informasi Pengajuan" subtitle="Identitas pemohon, persyaratan, dan data isian surat">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Jenis Surat</dt>
                            <dd class="font-semibold text-ink text-right">{{ $surat->jenis?->nama ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Pemohon</dt>
                            <dd class="font-semibold text-ink text-right">{{ $pemohonArr['nama'] ?? $warga?->nama_lengkap ?? $surat->user?->name ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">NIK (Tersamar)</dt>
                            <dd class="font-mono text-ink text-right">{{ $maskedNik }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Wilayah RT</dt>
                            <dd class="text-ink text-right">{{ $surat->rt?->nama ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5">
                            <dt class="text-ink-soft">Nomor Register</dt>
                            <dd class="font-mono font-semibold text-primary text-right">{{ $surat->nomor_surat ?? 'Diterbitkan saat terbit' }}</dd>
                        </div>
                    </dl>

                    @if ($extraIsian->isNotEmpty())
                        <div class="mt-4 pt-4 border-t border-primary/[0.06] space-y-2">
                            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">Data Isian Permohonan</p>
                            <div class="divide-y divide-primary/[0.06] rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08]">
                                @foreach ($extraIsian as $k => $v)
                                    <div class="px-3.5 py-2 flex justify-between gap-3 text-xs">
                                        <span class="text-ink-soft">{{ $fieldLabels[$k] ?? ucwords(str_replace('_', ' ', (string) $k)) }}</span>
                                        <span class="font-semibold text-ink text-right">{{ is_scalar($v) ? (string) $v : '-' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (count($surat->jenis?->persyaratan ?? []) > 0)
                        <div class="mt-4 pt-4 border-t border-primary/[0.06]">
                            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-2">Checklist Persyaratan</p>
                            <ul class="space-y-1.5 text-xs text-ink">
                                @foreach ($surat->jenis->persyaratan as $syarat)
                                    <li class="flex items-center gap-2">
                                        <i data-lucide="check-square" class="w-3.5 h-3.5 text-primary shrink-0"></i>
                                        <span>{{ $syarat }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </x-card>

                {{-- Panel Aksi Persetujuan / Penerbitan --}}
                @if ($surat->status === SuratStatus::MENUNGGU_KADES)
                    <x-card title="Keputusan Persetujuan Surat" subtitle="Setujui pengajuan atau kembalikan dengan catatan penolakan/revisi">
                        <form method="POST" action="{{ route('kades.surat.approve', $surat) }}" class="pb-4 border-b border-primary/[0.08]">
                            @csrf
                            <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full">
                                Setujui Pengajuan Surat
                            </x-button>
                        </form>

                        <form method="POST" action="{{ route('kades.surat.reject', $surat) }}" class="space-y-3 pt-4">
                            @csrf
                            <x-textarea label="Alasan Penolakan / Catatan Revisi (min. 20 karakter)" name="catatan_kades" rows="3" placeholder="Jelaskan kekeliruan data atau alasan penolakan..." required />
                            <div class="flex gap-2">
                                <button type="submit" name="mode" value="revisi" class="flex-1 h-10 px-4 rounded-full bg-warning/15 text-warning hover:bg-warning hover:text-white text-xs font-semibold transition-colors">
                                    Minta Revisi (Draft)
                                </button>
                                <button type="submit" name="mode" value="tolak" class="flex-1 h-10 px-4 rounded-full bg-danger text-white hover:brightness-105 text-xs font-semibold transition-all">
                                    Tolak Surat
                                </button>
                            </div>
                        </form>
                    </x-card>
                @elseif ($surat->status === SuratStatus::DISETUJUI_KADES)
                    <x-card title="Penerbitan Dokumen Resmi" subtitle="Sematkan TTD Kepala Desa + QR Verifikasi dan simpan arsip PDF final">
                        @if (! $kadesHasTtd)
                            <div class="p-3.5 rounded-2xl bg-warning/10 ring-1 ring-warning/25 text-xs text-ink space-y-2 mb-4">
                                <p class="font-semibold text-warning">Spesimen Tanda Tangan Belum Diunggah</p>
                                <p>Anda wajib mengunggah gambar tanda tangan terlebih dahulu agar dapat menerbitkan surat berstempel TTD &amp; QR.</p>
                                <x-button :href="route('kades.profil.edit')" :navigate="true" variant="secondary" size="sm" icon="upload">
                                    Unggah TTD di Profil
                                </x-button>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('kades.surat.terbitkan', $surat) }}">
                            @csrf
                            <x-button type="submit" variant="primary" size="md" icon="stamp" class="w-full">
                                Terbitkan Surat (PDF + TTD + QR)
                            </x-button>
                        </form>
                    </x-card>
                @endif

                <x-card title="Riwayat Status &amp; Log" subtitle="Audit aktivitas penerbitan dokumen">
                    <div class="space-y-2 text-xs">
                        @forelse ($logs as $log)
                            <div class="p-2.5 rounded-xl bg-primary-softer/60 flex justify-between gap-2">
                                <span class="text-ink font-medium">{{ $log->description }}</span>
                                <span class="font-mono text-ink-soft shrink-0">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                        @empty
                            <p class="text-ink-soft">Belum ada log perubahan untuk surat ini.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>

            {{-- Kolom Kanan: Preview PDF Real DomPDF --}}
            <div class="lg:col-span-7">
                <x-card title="Pratinjau Dokumen PDF (DomPDF)" subtitle="Tampilan dokumen resmi beserta nomor register, isi surat, serta TTD &amp; QR jika sudah diterbitkan">
                    <x-slot:actions>
                        <x-button :href="route('kades.surat.preview', $surat)" target="_blank" variant="outline" size="sm" icon="external-link">
                            Tab Baru
                        </x-button>
                    </x-slot:actions>

                    <div class="rounded-xl overflow-hidden ring-1 ring-primary/[0.12] bg-canvas">
                        <iframe
                            src="{{ route('kades.surat.preview', $surat) }}"
                            title="Pratinjau PDF Surat #{{ $surat->id }}"
                            class="w-full h-[680px] bg-white"
                        ></iframe>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
@endsection
