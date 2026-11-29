@extends('layouts.admin')

@section('title', 'Validasi Data Masyarakat — Admin SIGAP')
@section('page-title', 'Validasi Integritas Data Kependudukan')
@section('page-subtitle', 'Deteksi anomali data NIK ganda, KK tanpa kepala keluarga, tanggal lahir invalid, & warga tanpa RT')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex items-center justify-between gap-3">
            <x-button :href="route('admin.masyarakat.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Data Masyarakat
            </x-button>
            <x-badge :tone="$totalIssues > 0 ? 'warning' : 'success'">
                {{ $totalIssues }} Temuan Anomali
            </x-badge>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <x-card title="NIK Ganda" subtitle="{{ $duplicateNik->count() }} data terdeteksi memiliki hash NIK sama">
                @if ($duplicateNik->isEmpty())
                    <p class="text-xs text-success font-medium">Semua NIK penduduk unik.</p>
                @else
                    <ul class="space-y-2 text-xs">
                        @foreach ($duplicateNik as $w)
                            <li class="p-3 rounded-xl bg-danger/5 ring-1 ring-danger/15 flex justify-between">
                                <span class="font-semibold text-ink">{{ $w->nama_lengkap }}</span>
                                <span class="font-mono text-ink-soft">{{ $w->masked_nik }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card title="KK Tanpa Kepala Keluarga" subtitle="{{ $kkTanpaKepala->count() }} Kartu Keluarga belum menetapkan kepala keluarga">
                @if ($kkTanpaKepala->isEmpty())
                    <p class="text-xs text-success font-medium">Seluruh Kartu Keluarga memiliki kepala keluarga.</p>
                @else
                    <ul class="space-y-2 text-xs">
                        @foreach ($kkTanpaKepala as $kk)
                            <li class="p-3 rounded-xl bg-warning/5 ring-1 ring-warning/15 flex justify-between">
                                <span class="font-mono font-semibold text-ink">{{ $kk->masked_no_kk }}</span>
                                <span class="text-ink-soft">{{ $kk->rt?->nama ?? 'Tanpa RT' }} · {{ $kk->alamat ?? '-' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card title="Tanggal Lahir Melebihi Hari Ini" subtitle="{{ $tanggalLahirMasaDepan->count() }} data tidak logis">
                @if ($tanggalLahirMasaDepan->isEmpty())
                    <p class="text-xs text-success font-medium">Seluruh tanggal lahir warga valid.</p>
                @else
                    <ul class="space-y-2 text-xs">
                        @foreach ($tanggalLahirMasaDepan as $w)
                            <li class="p-3 rounded-xl bg-danger/5 ring-1 ring-danger/15 flex justify-between">
                                <span class="font-semibold text-ink">{{ $w->nama_lengkap }}</span>
                                <span class="font-mono text-danger">{{ $w->tanggal_lahir?->format('Y-m-d') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card title="Warga Tanpa Wilayah RT" subtitle="{{ $wargaTanpaRt->count() }} warga belum terhubung ke RT">
                @if ($wargaTanpaRt->isEmpty())
                    <p class="text-xs text-success font-medium">Seluruh warga telah terpetakan ke wilayah RT.</p>
                @else
                    <ul class="space-y-2 text-xs">
                        @foreach ($wargaTanpaRt as $w)
                            <li class="p-3 rounded-xl bg-warning/5 ring-1 ring-warning/15 flex justify-between">
                                <span class="font-semibold text-ink">{{ $w->nama_lengkap }}</span>
                                <span class="font-mono text-ink-soft">{{ $w->masked_nik }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>
    </div>
@endsection
