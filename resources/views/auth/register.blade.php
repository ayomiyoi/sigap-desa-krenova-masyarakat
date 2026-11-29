@extends('layouts.guest')

@section('title', 'Daftar Akun Warga — SIGAP')

@section('content')
    <div class="mb-6">
        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55 mb-1">REGISTRASI WARGA</p>
        <h1 class="font-heading text-2xl font-extrabold tracking-tightest text-ink">Daftar Akun Warga</h1>
        <p class="mt-1 text-sm text-ink-soft">Buat akun untuk melaporkan masalah wilayah dan mengajukan surat desa.</p>
    </div>

    @php
        $googleConfigured = filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    @endphp
    <a
        href="{{ route('auth.google') }}"
        class="relative z-10 cursor-pointer w-full h-11 px-5 rounded-full bg-white/95 ring-1 ring-primary/[0.12] shadow-soft hover:-translate-y-0.5 hover:shadow-lift text-sm font-semibold text-ink inline-flex items-center justify-center gap-2.5 transition-all duration-200"
    >
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z" />
            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z" />
            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z" />
            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z" />
        </svg>
        <span>Daftar Cepat dengan Google</span>
    </a>
    @if (! $googleConfigured)
        <p class="mt-2 text-[11px] text-warning font-medium text-center">
            Google OAuth belum dikonfigurasi pada server (.env <code>GOOGLE_CLIENT_ID</code> kosong).
        </p>
    @endif

    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-primary/[0.08]"></div>
        </div>
        <div class="relative flex justify-center">
            <span class="bg-white/90 px-3 uppercase tracking-[0.08em] text-[10px] font-bold text-ink-muted rounded-full">Atau isi formulir</span>
        </div>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <x-input label="Nama Lengkap" name="name" placeholder="Contoh: Budi Santoso" required autocomplete="name" />
        <x-input label="Alamat Email" name="email" type="email" placeholder="nama@email.com" required autocomplete="email" />
        <x-input label="Nomor HP / WhatsApp" name="no_hp" placeholder="08xxxxxxxxxx" helper="Opsional, untuk pemberitahuan tindak lanjut." />
        <x-input label="Kata Sandi" name="password" type="password" placeholder="Minimal 8 karakter" required autocomplete="new-password" />
        <x-input label="Konfirmasi Kata Sandi" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" required autocomplete="new-password" />

        <x-button type="submit" variant="primary" size="md" class="w-full" icon="user-plus">
            Buat Akun
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-soft">
        Sudah terdaftar?
        <a href="{{ route('login') }}" class="font-semibold text-primary hover:text-primary-dark">Masuk sekarang</a>
    </p>
@endsection
