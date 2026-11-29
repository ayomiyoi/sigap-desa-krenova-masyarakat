<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.head-assets')
    <title>@yield('title', 'SIGAP — Sistem Informasi Geografis dan Aspirasi Publik')</title>
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink antialiased selection:bg-primary-light selection:text-primary">
    <x-mesh-bg />

    {{-- Topbar Publik Frosted Glass (76px) --}}
    <header class="sticky top-0 z-40 h-[76px] bg-white/75 backdrop-blur-2xl backdrop-saturate-150 border-b border-primary/[0.06]">
        <div class="max-w-[1440px] mx-auto h-full px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center">
                <x-logo variant="primary" size="md" />
            </a>

            {{-- Navigasi Pill Desktop --}}
            <nav class="hidden md:flex items-center gap-1 p-1 rounded-full bg-primary-softer/80 ring-1 ring-primary/[0.06]">
                @php
                    $navLinks = [
                        ['route' => 'home', 'match' => 'home', 'label' => 'Beranda', 'icon' => 'layout-dashboard'],
                        ['route' => 'publik.peta', 'match' => 'publik.peta', 'label' => 'Peta Desa', 'icon' => 'map'],
                        ['route' => 'publik.potensi', 'match' => 'publik.potensi', 'label' => 'Potensi', 'icon' => 'compass'],
                        ['route' => 'publik.informasi', 'match' => 'publik.informasi*', 'label' => 'Informasi', 'icon' => 'file-text'],
                        ['route' => 'publik.laporan', 'match' => 'publik.laporan*', 'label' => 'Laporan Publik', 'icon' => 'clipboard-list'],
                        ['route' => 'surat.layanan.index', 'match' => 'surat.layanan.*', 'label' => 'Layanan Surat', 'icon' => 'file-check'],
                    ];
                @endphp

                @foreach ($navLinks as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @class([
                            'inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm transition-all duration-150',
                            'bg-gradient-to-r from-primary to-primary-mid text-white font-semibold shadow-green' => $active,
                            'text-ink-soft hover:text-primary hover:bg-primary-light/60 font-medium' => ! $active,
                        ])
                    >
                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    <x-button :href="route('dashboard')" variant="primary" size="md" icon="layout-dashboard">
                        Dashboard
                    </x-button>
                @else
                    <x-button :href="route('login')" variant="outline" size="md" class="hidden sm:inline-flex">
                        Masuk
                    </x-button>
                    <x-button :href="route('register')" variant="primary" size="md" iconEnd="arrow-right">
                        Daftar Warga
                    </x-button>
                @endauth

                <button
                    type="button"
                    onclick="document.getElementById('mobile-public-nav').classList.toggle('hidden')"
                    class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/80 ring-1 ring-primary/[0.08] text-ink shadow-soft"
                    aria-label="Buka menu navigasi"
                >
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
            </div>
        </div>

        {{-- Drawer Mobile --}}
        <div id="mobile-public-nav" class="hidden md:hidden bg-white/90 backdrop-blur-2xl border-b border-primary/[0.06] px-4 py-3 space-y-1 shadow-soft">
            @foreach ($navLinks as $item)
                <a
                    href="{{ route($item['route']) }}"
                    @class([
                        'flex items-center gap-2.5 px-4 py-2.5 rounded-[12px] text-sm font-medium',
                        'bg-gradient-to-r from-primary to-primary-mid text-white font-semibold' => request()->routeIs($item['match']),
                        'text-ink-soft hover:bg-primary-light/60 hover:text-primary' => ! request()->routeIs($item['match']),
                    ])
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-[18px] h-[18px]"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
            @guest
                <div class="pt-2 border-t border-primary/[0.06] flex gap-2">
                    <x-button :href="route('login')" variant="outline" size="md" class="w-full">Masuk</x-button>
                </div>
            @endguest
        </div>
    </header>

    {{-- Konten Utama --}}
    <main class="flex-1">
        @if (session()->hasAny(['success', 'error', 'warning', 'info']) || $errors->any())
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <x-toast />
            </div>
        @endif
        @yield('content')
    </main>

    {{-- Footer Transparan Halus --}}
    <footer class="bg-white/60 backdrop-blur-xl border-t border-primary/[0.06] mt-12">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <x-logo variant="primary" size="sm" :showTagline="true" />
            <p class="text-xs text-ink-soft">
                &copy; {{ date('Y') }} SIGAP — Sistem Informasi Geografis dan Aspirasi Publik (KRENOVA).
            </p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
