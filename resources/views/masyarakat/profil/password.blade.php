@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Ubah Kata Sandi — SIGAP')
@section('page-title', 'Ubah Kata Sandi')
@section('page-subtitle', 'Ganti kata sandi akun Anda (minimal 8 karakter, kombinasi huruf dan angka)')

@section('content')
    <div class="max-w-md space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Dashboard
            </x-button>
        </div>

        <form method="POST" action="{{ route('masyarakat.profil.password.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="Ubah Kata Sandi" subtitle="Masukkan kata sandi lama, kata sandi baru, dan konfirmasi">
                <div class="space-y-4">
                    <x-input label="Kata Sandi Lama" name="current_password" type="password" required helper="Masukkan kata sandi akun saat ini." />
                    <x-input label="Kata Sandi Baru" name="password" type="password" required helper="Minimal 8 karakter, kombinasi huruf dan angka." />
                    <x-input label="Konfirmasi Kata Sandi Baru" name="password_confirmation" type="password" required />
                </div>
            </x-card>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="key-round">Simpan Kata Sandi</x-button>
            </div>
        </form>
    </div>
@endsection
