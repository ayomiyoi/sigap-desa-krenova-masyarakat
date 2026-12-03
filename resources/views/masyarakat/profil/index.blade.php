@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Profil — SIGAP')
@section('page-title', 'Profil Masyarakat')
@section('page-subtitle', 'Kelola data diri, NIK, dan informasi akun Anda')

@section('content')
    <div class="max-w-4xl space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Dashboard
            </x-button>
        </div>

        <form method="POST" action="{{ route('masyarakat.profil.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="Data Akun" subtitle="Informasi login dan kontak pemegang akun">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Nama Lengkap" name="name" :value="$user->name" required />
                    <x-input label="Alamat Email" name="email" type="email" :value="$user->email" required />
                    <x-phone-input label="No. HP / WhatsApp" name="no_hp" :value="$user->no_hp" helper="Pilih kode negara, lalu masukkan nomor tanpa awalan 0. Dipakai untuk notifikasi status laporan dan pengajuan surat." />
                </div>
            </x-card>

            <x-card title="Data Diri (FR-PRO-01)" subtitle="NIK 16 digit, data keluarga, dan identitas diri warga">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-input label="NIK (16 Digit)" name="nik" :value="$warga?->nik" required helper="NIK warga harus 16 digit dan unik." />
                    <x-input label="Nama Lengkap" name="nama_lengkap" :value="$warga?->nama_lengkap" required />
                    <x-select label="Jenis Kelamin" name="jenis_kelamin" required>
                        <option value="L" @selected((string) old('jenis_kelamin', $warga?->jenis_kelamin ?? 'L') === 'L')>Laki-laki</option>
                        <option value="P" @selected((string) old('jenis_kelamin', $warga?->jenis_kelamin ?? 'L') === 'P')>Perempuan</option>
                    </x-select>
                    <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" :value="$warga?->tanggal_lahir?->format('Y-m-d')" required />
                    <x-input label="Tempat Lahir" name="tempat_lahir" :value="$warga?->tempat_lahir" />
                    <x-input label="Agama" name="agama" :value="$warga?->agama" />
                    <x-input label="Pekerjaan" name="pekerjaan" :value="$warga?->pekerjaan" />
                    <x-select label="Status Perkawinan" name="status_keluarga" required>
                        @foreach (['kepala_keluarga' => 'Kepala Keluarga', 'istri' => 'Istri', 'anak' => 'Anak', 'lainnya' => 'Lainnya'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status_keluarga', $warga?->status_keluarga ?? 'kepala_keluarga') === $value)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </div>
            </x-card>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">Simpan Data Diri</x-button>
            </div>
        </form>
    </div>
@endsection
