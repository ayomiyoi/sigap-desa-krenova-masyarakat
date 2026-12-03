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
        <div class="max-w-[1440px] mx-auto h-full px-3 sm:px-6 lg:px-8 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ route('home') }}" class="flex items-center shrink-0 rounded-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" aria-label="SIGAP — Beranda">
                <x-logo variant="primary" size="md" />
            </a>

            {{-- Navigasi Pill Desktop --}}
            <nav class="hidden lg:flex items-center gap-1 p-1 rounded-full bg-primary-softer/80 ring-1 ring-primary/[0.06]" aria-label="Navigasi utama">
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
                        @if ($active) aria-current="page" @endif
                        @class([
                            'inline-flex items-center gap-1.5 xl:gap-2 px-2.5 xl:px-4 py-2 rounded-full text-[13px] xl:text-sm transition-all duration-150 whitespace-nowrap focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                            'bg-gradient-to-r from-primary to-primary-mid text-white font-semibold shadow-green' => $active,
                            'text-ink-soft hover:text-primary hover:bg-primary-light/60 font-medium' => ! $active,
                        ])
                    >
                        <i data-lucide="{{ $item['icon'] }}" class="hidden xl:block w-4 h-4"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                @auth
                    <x-button :href="route('dashboard')" variant="primary" size="md" icon="layout-dashboard" class="px-4 sm:px-5">
                        Dashboard
                    </x-button>
                @else
                    <span class="hidden xl:inline-flex">
                        <x-button :href="route('login')" variant="outline" size="md">
                            Masuk
                        </x-button>
                    </span>
                    <x-button :href="route('register')" variant="primary" size="md" class="px-4 sm:px-5">
                        Daftar<span class="hidden sm:inline">&nbsp;Warga</span>
                    </x-button>
                @endauth

                <button
                    id="mobile-public-nav-toggle"
                    type="button"
                    class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/80 ring-1 ring-primary/[0.08] text-ink shadow-soft transition-colors hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    aria-expanded="false"
                    aria-controls="mobile-public-nav"
                    aria-label="Buka menu navigasi"
                >
                    <i data-lucide="menu" data-menu-icon class="w-5 h-5"></i>
                    <i data-lucide="x" data-close-icon class="hidden w-5 h-5"></i>
                </button>
            </div>
        </div>

        {{-- Drawer Mobile --}}
        <div id="mobile-public-nav" class="hidden lg:hidden bg-white/95 backdrop-blur-2xl border-b border-primary/[0.06] px-4 py-3 space-y-1 shadow-soft max-h-[calc(100dvh-76px)] overflow-y-auto overscroll-contain">
            @foreach ($navLinks as $item)
                <a
                    href="{{ route($item['route']) }}"
                    @if (request()->routeIs($item['match'])) aria-current="page" @endif
                    @class([
                        'flex items-center gap-2.5 px-4 py-2.5 rounded-[12px] text-sm font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                        'bg-gradient-to-r from-primary to-primary-mid text-white font-semibold' => request()->routeIs($item['match']),
                        'text-ink-soft hover:bg-primary-light/60 hover:text-primary' => ! request()->routeIs($item['match']),
                    ])
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-[18px] h-[18px]"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
            @guest
                <div class="pt-2 border-t border-primary/[0.06] grid grid-cols-2 gap-2">
                    <x-button :href="route('login')" variant="outline" size="md" class="w-full">Masuk</x-button>
                    <x-button :href="route('register')" variant="primary" size="md" class="w-full">Daftar</x-button>
                </div>
            @else
                <div class="pt-2 border-t border-primary/[0.06]">
                    <x-button :href="route('dashboard')" variant="primary" size="md" icon="layout-dashboard" class="w-full">Dashboard</x-button>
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

    <script>
        (() => {
            const toggle = document.getElementById('mobile-public-nav-toggle');
            const panel = document.getElementById('mobile-public-nav');

            if (!toggle || !panel) {
                return;
            }

            let lastFocused = null;

            const setOpen = (open, restoreFocus = false) => {
                panel.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                // Lucide replaces <i> with <svg>, so query the current nodes each time.
                toggle.querySelector('[data-menu-icon]')?.classList.toggle('hidden', open);
                toggle.querySelector('[data-close-icon]')?.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);

                if (open) {
                    lastFocused = document.activeElement;
                    panel.querySelector('a')?.focus({ preventScroll: true });
                } else if (restoreFocus && lastFocused instanceof HTMLElement) {
                    lastFocused.focus({ preventScroll: true });
                }
            };

            toggle.addEventListener('click', () => setOpen(panel.classList.contains('hidden')));

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
                    setOpen(false, true);
                }
            });

            document.addEventListener('click', (event) => {
                if (panel.classList.contains('hidden')) {
                    return;
                }
                if (!panel.contains(event.target) && !toggle.contains(event.target)) {
                    setOpen(false);
                }
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024) {
                    setOpen(false);
                }
            });

            panel.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => setOpen(false));
            });
        })();
    </script>
</body>
</html>
