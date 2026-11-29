<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.head-assets')
    <title>@yield('title', 'Autentikasi — SIGAP')</title>
</head>
<body class="min-h-screen bg-canvas text-ink antialiased flex flex-col justify-center py-10 px-4 sm:px-6 selection:bg-primary-light selection:text-primary">
    <x-mesh-bg />

    <div class="relative z-10 w-full max-w-md mx-auto">
        <div class="flex flex-col items-center text-center mb-6" data-gsap="fade-up">
            <a href="{{ route('home') }}" class="inline-flex">
                <x-logo variant="primary" size="lg" />
            </a>
            <p class="mt-2 text-sm text-ink-soft">Desa Terhubung, Masyarakat Terlayani.</p>
        </div>

        <div class="bg-white/80 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.06] rounded-[22px] shadow-glass p-6 sm:p-8" data-gsap="fade-up">
            <x-toast />
            @yield('content')
        </div>

        <p class="mt-6 text-center text-xs text-ink-soft">
            <a href="{{ route('home') }}" class="group inline-flex items-center gap-1.5 hover:text-primary font-medium transition-colors">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5 transition-transform group-hover:-translate-x-0.5"></i>
                Kembali ke Beranda Publik
            </a>
        </p>
    </div>
</body>
</html>
