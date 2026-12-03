@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Perbaiki Pengajuan Surat — SIGAP')
@section('page-title', 'Perbaiki Pengajuan Surat')
@section('page-subtitle', $jenis->nama)

@section('content')
    <div class="max-w-3xl space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('masyarakat.pengajuan.show', $surat)" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                Kembali ke Detail Pengajuan
            </x-button>
            <x-badge :status="$surat->status" />
        </div>

        @if (filled($surat->catatan_kades ?? $surat->catatan_rt))
            <div class="p-4 rounded-2xl bg-warning/10 ring-1 ring-warning/25 text-xs text-ink space-y-1">
                <p class="font-bold text-warning uppercase tracking-[0.06em]">Catatan Petugas</p>
                <p class="leading-relaxed">{{ $surat->catatan_kades ?: $surat->catatan_rt }}</p>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('masyarakat.pengajuan.update', $surat) }}"
            enctype="multipart/form-data"
            class="space-y-5"
            x-data="{ submitting: false }"
            @submit="submitting = true"
        >
            @csrf
            @method('PUT')

            @include('masyarakat.surat._form-fields', [
                'jenis' => $jenis,
                'formFields' => $formFields,
                'persyaratanList' => $persyaratanList,
                'prefillPemohon' => $prefillPemohon,
                'rtList' => $rtList,
                'defaultRtId' => $defaultRtId,
                'existingIsian' => $surat->data_isian ?? [],
                'existingBerkas' => $existingBerkas,
            ])

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <x-button :href="route('masyarakat.pengajuan.show', $surat)" :navigate="true" variant="outline" size="md">
                    Batal
                </x-button>
                <x-button type="submit" variant="primary" size="md" icon="send" x-bind:disabled="submitting">
                    <span x-show="!submitting">Perbaiki &amp; Kirim Ulang</span>
                    <span x-show="submitting" x-cloak>Mengirim Pengajuan...</span>
                </x-button>
            </div>
        </form>
    </div>
@endsection
