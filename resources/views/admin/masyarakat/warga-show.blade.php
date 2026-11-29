@extends('layouts.admin')

@section('title', 'Detail Warga — Admin SIGAP')
@section('page-title', 'Detail Penduduk')
@section('page-subtitle', $warga->nama_lengkap)

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex items-center justify-between gap-3">
            <x-button :href="route('admin.masyarakat.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Data Masyarakat
            </x-button>
            <x-button :href="route('admin.masyarakat.warga.edit', $warga)" :navigate="true" variant="primary" size="md" icon="pencil">
                Edit Data Warga
            </x-button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-6">
                <x-card title="Biodata Penduduk" subtitle="Akses NIK lengkap tercatat di log keamanan">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">NIK</dt>
                            <dd class="font-mono font-bold text-ink tabular-nums">{{ $canViewFullNik ? $warga->nik : $warga->masked_nik }}</dd>
                        </div>
                        <div class="flex justify-between py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nama Lengkap</dt>
                            <dd class="font-semibold text-ink">{{ $warga->nama_lengkap }}</dd>
                        </div>
                        <div class="flex justify-between py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Jenis Kelamin</dt>
                            <dd class="text-ink">{{ $warga->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}</dd>
                        </div>
                        <div class="flex justify-between py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Tempat / Tgl Lahir</dt>
                            <dd class="text-ink">{{ $warga->tempat_lahir ?? '-' }}, {{ $warga->tanggal_lahir?->translatedFormat('d F Y') }}</dd>
                        </div>
                        <div class="flex justify-between py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Wilayah RT</dt>
                            <dd class="text-ink">{{ $warga->rt?->nama ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between py-2">
                            <dt class="text-ink-soft">Status Kependudukan</dt>
                            <dd><x-badge tone="primary">{{ ucfirst($warga->status_kependudukan) }}</x-badge></dd>
                        </div>
                    </dl>
                </x-card>
            </div>

            <div class="lg:col-span-6">
                <x-card title="Catat &amp; Riwayat Mutasi" subtitle="Kelahiran, kematian, pindah masuk/keluar">
                    <form method="POST" action="{{ route('admin.masyarakat.warga.mutasi', $warga) }}" class="space-y-3 mb-5 pb-5 border-b border-primary/[0.06]">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-select label="Jenis Mutasi" name="tipe" required>
                                <option value="lahir">Lahir</option>
                                <option value="wafat">Wafat</option>
                                <option value="pindah_masuk">Pindah Masuk</option>
                                <option value="pindah_keluar">Pindah Keluar</option>
                            </x-select>
                            <x-input label="Tanggal" name="tanggal" type="date" :value="now()->format('Y-m-d')" required />
                        </div>
                        <x-textarea label="Keterangan" name="keterangan" rows="2" placeholder="Catatan peristiwa mutasi..." />
                        <div class="flex justify-end">
                            <x-button type="submit" variant="primary" size="sm" icon="save">Catat Mutasi</x-button>
                        </div>
                    </form>

                    @if ($warga->mutasi->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada riwayat mutasi.</p>
                    @else
                        <div class="space-y-2 text-xs">
                            @foreach ($warga->mutasi as $mut)
                                <div class="p-3 rounded-xl bg-primary-softer/70 flex justify-between gap-3">
                                    <div>
                                        <span class="font-semibold text-ink">{{ ucwords(str_replace('_', ' ', $mut->tipe)) }}</span>
                                        @if ($mut->keterangan) <p class="text-ink-soft">{{ $mut->keterangan }}</p> @endif
                                    </div>
                                    <span class="font-mono text-ink-soft">{{ $mut->tanggal?->format('d/m/Y') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection
