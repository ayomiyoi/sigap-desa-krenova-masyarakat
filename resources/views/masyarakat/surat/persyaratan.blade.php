@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Persyaratan ' . $jenis->nama . ' — SIGAP')
@section('page-title', 'Persyaratan Surat')
@section('page-subtitle', $jenis->nama)

@section('content')
    <div class="max-w-3xl space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('masyarakat.surat.index')" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                Kembali ke Katalog Surat
            </x-button>
            @if ($jenis->kode_klasifikasi)
                <x-badge tone="primary">Kode Klasifikasi {{ $jenis->kode_klasifikasi }}</x-badge>
            @endif
        </div>

        @if (! $profilStatus['lengkap'])
            <div class="p-4 rounded-2xl bg-warning/10 ring-1 ring-warning/25 text-xs text-ink flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-warning shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-semibold text-warning">Perhatian Kelengkapan Data Diri</p>
                    <p class="text-ink-soft mt-0.5">
                        Data profil Anda belum mencatat: <strong>{{ implode(', ', $profilStatus['missing']) }}</strong>.
                        Siapkan data tersebut karena wajib diisi pada formulir pengajuan.
                    </p>
                </div>
            </div>
        @endif

        <x-card title="{{ $jenis->nama }}" subtitle="{{ $jenis->deskripsi ?: 'Periksa seluruh dokumen persyaratan sebelum mengajukan surat' }}">
            <div
                x-data="{
                    total: {{ collect($persyaratanList)->where('wajib', true)->count() }},
                    checked: [],
                    get allChecked() {
                        return this.total === 0 || this.checked.length >= this.total;
                    }
                }"
                class="space-y-5"
            >
                <div class="flex flex-wrap items-center gap-4 text-xs text-ink-soft p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08]">
                    <span class="inline-flex items-center gap-1.5">
                        <i data-lucide="clock" class="w-4 h-4 text-primary"></i>
                        Estimasi Proses: <strong class="text-ink">{{ data_get($jenis->template_settings, 'estimasi_hari', 2) }} hari kerja</strong>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i data-lucide="file-up" class="w-4 h-4 text-primary"></i>
                        Format Berkas: <strong class="text-ink">PDF / JPG / PNG (maks. 5 MB)</strong>
                    </span>
                </div>

                <div>
                    <h3 class="font-heading text-sm font-bold text-ink mb-3">Checklist Kelengkapan Persyaratan</h3>

                    @if (count($persyaratanList) === 0)
                        <p class="text-xs text-ink-soft">Tidak ada dokumen persyaratan khusus untuk jenis surat ini.</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($persyaratanList as $syarat)
                                <label class="flex items-start gap-3 p-3.5 rounded-2xl bg-white ring-1 ring-primary/[0.08] hover:ring-primary/25 cursor-pointer transition-all">
                                    @if ($syarat['wajib'])
                                        <input
                                            type="checkbox"
                                            value="{{ $syarat['index'] }}"
                                            x-model="checked"
                                            class="mt-0.5 rounded border-primary/30 text-primary focus:ring-primary/30"
                                        >
                                    @else
                                        <input
                                            type="checkbox"
                                            class="mt-0.5 rounded border-primary/30 text-primary focus:ring-primary/30"
                                        >
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-sm font-semibold text-ink">{{ $syarat['nama'] }}</span>
                                            <x-badge :tone="$syarat['wajib'] ? 'warning' : 'neutral'">
                                                {{ $syarat['wajib'] ? 'Wajib' : 'Opsional' }}
                                            </x-badge>
                                        </div>
                                        <p class="text-xs text-ink-soft mt-0.5">Siapkan pindaian/foto yang terbaca jelas untuk diunggah di langkah berikutnya.</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-primary/[0.06] flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs text-ink-soft">
                        <span x-show="!allChecked" x-cloak>Centang seluruh syarat wajib di atas untuk memastikan kesiapan berkas Anda.</span>
                        <span x-show="allChecked" class="text-primary font-semibold">Semua persyaratan siap, Anda dapat melanjutkan ke formulir pengajuan.</span>
                    </p>

                    <x-button :href="route('masyarakat.surat.create', $jenis)" :navigate="true" variant="primary" size="md" iconEnd="arrow-right">
                        Lanjut Isi Formulir Pengajuan
                    </x-button>
                </div>
            </div>
        </x-card>
    </div>
@endsection
