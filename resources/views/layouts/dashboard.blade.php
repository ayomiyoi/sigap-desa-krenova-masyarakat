<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.head-assets')
    <title>@yield('title', 'Dashboard — SIGAP')</title>
    @livewireStyles
    @stack('styles')
</head>
<body class="min-h-screen bg-canvas text-ink antialiased selection:bg-primary-light selection:text-primary">
    {{-- Mesh Background Fixed (Apple-inspired, Green-forward) --}}
    <x-mesh-bg />

    <div class="min-h-screen flex">
        @if (View::hasSection('sidebar'))
            @yield('sidebar')
        @else
            {{-- Sidebar Frosted Glass Persisten (272px / collapsed 80px) --}}
            @persist('dashboard-sidebar')
        <div
            x-data="{
                sidebarCollapsed: false,
                mobileOpen: false,
                currentPath: window.location.pathname
            }"
            x-on:toggle-admin-sidebar.window="mobileOpen = !mobileOpen"
            x-on:keydown.escape.window="mobileOpen = false"
            x-on:resize.window.debounce.150ms="if (window.innerWidth >= 1024) mobileOpen = false"
            x-on:livewire:navigated.window="currentPath = window.location.pathname; mobileOpen = false"
            x-effect="document.body.style.overflow = mobileOpen ? 'hidden' : ''; window.dispatchEvent(new CustomEvent('admin-sidebar-state', { detail: { open: mobileOpen } }))"
            class="contents"
        >
            <div
                x-show="mobileOpen"
                x-cloak
                @click="mobileOpen = false"
                class="fixed inset-0 z-40 bg-ink/25 backdrop-blur-sm lg:hidden"
            ></div>

            <aside
                id="admin-sidebar"
                aria-label="Menu navigasi admin"
                :class="[
                    sidebarCollapsed ? 'lg:w-[84px]' : 'lg:w-[272px]',
                    mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
                ]"
                class="fixed lg:sticky top-0 left-0 z-50 h-screen w-[272px] shrink-0 bg-white/75 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.06] shadow-glass flex flex-col transition-all duration-200"
            >
                {{-- Header Brand Sidebar (76px) --}}
                @php
                    $sidebarLogoPath = pengaturan('logo');
                    $sidebarLogoUrl = ($sidebarLogoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($sidebarLogoPath))
                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($sidebarLogoPath)
                        : null;
                    $sidebarNamaDesa = pengaturan('nama_desa', 'SIGAP');
                @endphp
                <div class="h-[76px] px-5 border-b border-primary/[0.06] flex items-center justify-between gap-2">
                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="flex items-center overflow-hidden" aria-label="Dashboard Admin SIGAP">
                        @if ($sidebarLogoUrl)
                            <span x-show="!sidebarCollapsed" class="inline-flex items-center gap-2.5 select-none">
                                <img src="{{ $sidebarLogoUrl }}" alt="Logo {{ $sidebarNamaDesa }}" class="w-8 h-8 rounded-[10px] object-contain bg-white ring-1 ring-primary/15 shrink-0">
                                <span class="flex flex-col leading-none">
                                    <span class="font-heading font-extrabold tracking-tightest text-base text-ink">SIGAP</span>
                                    <span class="text-[11px] font-medium text-ink-soft truncate max-w-[130px]">{{ $sidebarNamaDesa }}</span>
                                </span>
                            </span>
                            <span x-show="sidebarCollapsed" x-cloak>
                                <img src="{{ $sidebarLogoUrl }}" alt="Logo {{ $sidebarNamaDesa }}" class="w-8 h-8 rounded-[10px] object-contain bg-white ring-1 ring-primary/15 shrink-0">
                            </span>
                        @else
                            <span x-show="!sidebarCollapsed">
                                <x-logo variant="primary" size="sm" />
                            </span>
                            <span x-show="sidebarCollapsed" x-cloak>
                                <x-logo variant="icon" size="sm" />
                            </span>
                        @endif
                    </a>

                    <button
                        type="button"
                        @click="sidebarCollapsed = !sidebarCollapsed"
                        class="hidden lg:inline-flex items-center justify-center w-8 h-8 rounded-full text-ink-soft hover:text-primary hover:bg-primary-light/60 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        title="Ciutkan / Perluas Sidebar"
                        aria-label="Ciutkan atau perluas sidebar"
                    >
                        <i data-lucide="panel-left" class="w-4 h-4"></i>
                    </button>

                    <button
                        type="button"
                        @click="mobileOpen = false"
                        class="lg:hidden inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-softer text-ink-soft hover:text-primary hover:bg-primary-light/60 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        aria-label="Tutup menu navigasi"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                {{-- Navigasi Menu Tanpa Reload (wire:navigate) --}}
                @php
                    $menuGroups = [
                        'UTAMA' => [
                            ['label' => 'Dashboard', 'href' => route('admin.dashboard'), 'prefix' => '/admin', 'exact' => true, 'icon' => 'layout-dashboard'],
                        ],
                        'MASTER DATA' => [
                            ['label' => 'Pengguna & Role', 'href' => route('admin.users.index'), 'prefix' => '/admin/users', 'exact' => false, 'icon' => 'users'],
                            ['label' => 'Data Masyarakat', 'href' => route('admin.masyarakat.index'), 'prefix' => '/admin/masyarakat', 'exact' => false, 'icon' => 'contact'],
                            ['label' => 'Wilayah & GIS', 'href' => route('admin.wilayah.index'), 'prefix' => '/admin/wilayah', 'exact' => false, 'icon' => 'map-pin'],
                            ['label' => 'Kategori Laporan', 'href' => route('admin.kategori-laporan.index'), 'prefix' => '/admin/kategori-laporan', 'exact' => false, 'icon' => 'clipboard-list'],
                            ['label' => 'Jenis Surat', 'href' => route('admin.jenis-surat.index'), 'prefix' => '/admin/jenis-surat', 'exact' => false, 'icon' => 'file-text'],
                            ['label' => 'Potensi Desa', 'href' => route('admin.potensi.index'), 'prefix' => '/admin/potensi', 'exact' => false, 'icon' => 'compass'],
                            ['label' => 'Fasilitas Desa', 'href' => route('admin.fasilitas.index'), 'prefix' => '/admin/fasilitas', 'exact' => false, 'icon' => 'building-2'],
                        ],
                        'MONITORING & ARSIP' => [
                            ['label' => 'Monitoring Laporan', 'href' => route('admin.laporan.index'), 'prefix' => '/admin/laporan', 'exact' => false, 'icon' => 'eye'],
                            ['label' => 'Arsip Surat', 'href' => route('admin.surat.index'), 'prefix' => '/admin/surat', 'exact' => false, 'icon' => 'archive'],
                            ['label' => 'Layanan Form Surat', 'href' => route('surat.layanan.index'), 'prefix' => '/layanan-surat', 'exact' => false, 'icon' => 'file-check'],
                        ],
                        'SISTEM & PUBLIKASI' => [
                            ['label' => 'Berita & Konten', 'href' => route('admin.berita.index'), 'prefix' => '/admin/berita', 'exact' => false, 'icon' => 'newspaper'],
                            ['label' => 'Log Aktivitas', 'href' => route('admin.log.index'), 'prefix' => '/admin/log', 'exact' => false, 'icon' => 'history'],
                            ['label' => 'Backup Data', 'href' => route('admin.backup.index'), 'prefix' => '/admin/backup', 'exact' => false, 'icon' => 'hard-drive-download'],
                            ['label' => 'Pengaturan Desa', 'href' => route('admin.pengaturan.edit'), 'prefix' => '/admin/pengaturan-desa', 'exact' => false, 'icon' => 'settings'],
                        ],
                    ];
                @endphp

                <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-5">
                    @foreach ($menuGroups as $groupLabel => $items)
                        <div>
                            <p x-show="!sidebarCollapsed" class="px-3 mb-2 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">
                                {{ $groupLabel }}
                            </p>
                            <div class="space-y-1">
                                @foreach ($items as $menu)
                                    @php
                                        $activeCondition = $menu['exact']
                                            ? "currentPath === '{$menu['prefix']}'"
                                            : "currentPath.startsWith('{$menu['prefix']}')";
                                    @endphp
                                    <a
                                        href="{{ $menu['href'] }}"
                                        wire:navigate
                                        :class="{{ $activeCondition }}
                                            ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green font-semibold'
                                            : 'text-ink-soft hover:bg-primary-light/60 hover:text-primary font-medium'"
                                        :aria-label="sidebarCollapsed ? '{{ $menu['label'] }}' : null"
                                        :title="sidebarCollapsed ? '{{ $menu['label'] }}' : null"
                                        :aria-current="{{ $activeCondition }} ? 'page' : null"
                                        class="group flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-[12px] text-sm transition-all duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                    >
                                        <span class="flex items-center gap-3 min-w-0">
                                            <i data-lucide="{{ $menu['icon'] }}" class="w-[18px] h-[18px] shrink-0"></i>
                                            <span x-show="!sidebarCollapsed" class="truncate">{{ $menu['label'] }}</span>
                                        </span>
                                        <span
                                            x-show="!sidebarCollapsed && ({{ $activeCondition }})"
                                            x-cloak
                                            class="w-2 h-2 rounded-full bg-secondary shadow-[0_0_8px_#A7C957] shrink-0"
                                        ></span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                {{-- Footer Sidebar --}}
                <div class="p-3.5 border-t border-primary/[0.06]">
                    <a
                        href="{{ route('home') }}"
                        :aria-label="sidebarCollapsed ? 'Portal Publik Desa' : null"
                        :title="sidebarCollapsed ? 'Portal Publik Desa' : null"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-[12px] text-sm font-medium text-ink-soft hover:bg-primary-light/60 hover:text-primary transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    >
                        <i data-lucide="globe" class="w-[18px] h-[18px] shrink-0"></i>
                        <span x-show="!sidebarCollapsed" class="truncate">Portal Publik Desa</span>
                    </a>
                </div>
            </aside>
        </div>
        @endpersist
        @endif

        {{-- Kolom Konten Utama --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Topbar Frosted Glass (76px) --}}
            <header class="sticky top-0 z-30 h-[76px] bg-white/70 backdrop-blur-2xl backdrop-saturate-150 border-b border-primary/[0.06] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        x-data="{ sidebarOpen: false }"
                        x-on:admin-sidebar-state.window="sidebarOpen = $event.detail.open"
                        :aria-expanded="sidebarOpen.toString()"
                        aria-controls="{{ auth()->user()?->hasRole('kepala_desa') ? 'kades-sidebar' : ((auth()->user()?->hasRole('masyarakat') ?? false) ? 'masyarakat-sidebar' : 'admin-sidebar') }}"
                        onclick="window.dispatchEvent(new CustomEvent('toggle-admin-sidebar'))"
                        class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/80 ring-1 ring-primary/[0.08] text-ink shadow-soft transition-colors hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        aria-label="Buka menu navigasi"
                    >
                        <i data-lucide="menu" class="w-4 h-4"></i>
                    </button>
                    <div class="min-w-0">
                        <h1 class="font-heading text-lg sm:text-xl font-bold tracking-tightest text-ink truncate">@yield('page-title', 'Dashboard')</h1>
                        @hasSection('page-subtitle')
                            <p class="text-xs text-ink-soft truncate hidden sm:block">@yield('page-subtitle')</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                    {{-- Pill & Dropdown Notifikasi Dinamis --}}
                    @php
                        $unreadCount = \App\Models\Notifikasi::query()
                            ->where('user_id', auth()->id())
                            ->whereNull('read_at')
                            ->count();
                        $latestNotifikasi = \App\Models\Notifikasi::query()
                            ->where('user_id', auth()->id())
                            ->latest()
                            ->take(5)
                            ->get();
                        $isMasyarakatNotifikasi = (auth()->user()?->hasRole('masyarakat') ?? false);
                        $isKadesNotifikasi = (auth()->user()?->hasRole('kepala_desa') ?? false);
                        $notifikasiIndexUrl = $isMasyarakatNotifikasi
                            ? route('masyarakat.notifikasi.index')
                            : ($isKadesNotifikasi ? route('kades.notifikasi.index') : route('admin.log.index'));
                        $notifikasiIndexLabel = ($isMasyarakatNotifikasi || $isKadesNotifikasi)
                            ? 'Lihat Semua Notifikasi'
                            : 'Lihat Log Aktivitas';
                        $markAllNotifikasiRoute = $isMasyarakatNotifikasi
                            ? route('masyarakat.notifikasi.baca-semua')
                            : ($isKadesNotifikasi ? route('kades.notifikasi.read-all') : null);
                    @endphp
                    <div
                        x-data="{ open: false }"
                        @keydown.escape.window="if (open) { open = false; $refs.notifButton?.focus() }"
                        class="relative"
                    >
                        <button
                            type="button"
                            x-ref="notifButton"
                            @click="open = !open"
                            @click.outside="open = false"
                            :aria-expanded="open.toString()"
                            aria-haspopup="true"
                            aria-controls="notifikasi-dropdown"
                            class="relative inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/80 ring-1 ring-primary/[0.06] text-ink-soft hover:text-primary shadow-soft cursor-pointer transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            aria-label="Notifikasi"
                        >
                            <i data-lucide="bell" class="w-4 h-4"></i>
                            @if ($unreadCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-primary text-white text-[10px] font-bold flex items-center justify-center tabular-nums shadow-soft">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div
                            id="notifikasi-dropdown"
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            class="fixed inset-x-4 top-[84px] w-auto max-h-[calc(100dvh-6rem)] overflow-y-auto overscroll-contain rounded-2xl bg-white/90 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.08] shadow-lift p-4 z-50 space-y-2.5 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80 sm:max-h-[70vh]"
                            role="region"
                            aria-label="Daftar notifikasi"
                        >
                            <div class="flex flex-wrap items-center justify-between border-b border-primary/[0.06] pb-2 gap-2">
                                <span class="text-xs font-bold text-ink">Notifikasi ({{ $unreadCount }} belum dibaca)</span>
                                @if ($markAllNotifikasiRoute && $unreadCount > 0)
                                    <form method="POST" action="{{ $markAllNotifikasiRoute }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary-light/80 text-primary text-[11px] font-bold ring-1 ring-primary/15 hover:bg-primary-light transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                            <i data-lucide="check-check" class="w-3 h-3"></i>
                                            <span>Tandai Semua Dibaca</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                            @forelse ($latestNotifikasi as $n)
                                @if ($isMasyarakatNotifikasi)
                                    <a href="{{ route('masyarakat.notifikasi.show', $n) }}" wire:navigate class="block p-2.5 rounded-xl bg-primary-softer/70 text-xs group transition-colors hover:bg-primary-light/70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $n->read_at === null ? 'ring-1 ring-primary/15' : '' }}">
                                    <div class="flex items-start gap-2">
                                        @if ($n->read_at === null)
                                            <span class="w-2 h-2 rounded-full bg-primary shrink-0 mt-1"></span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink group-hover:text-primary transition-colors">{{ $n->judul }}</p>
                                            <p class="text-ink-soft mt-0.5 leading-relaxed">{{ $n->pesan }}</p>
                                        </div>
                                        </div>
                                    </a>
                                @else
                                    <div class="p-2.5 rounded-xl bg-primary-softer/70 text-xs">
                                        <p class="font-semibold text-ink">{{ $n->judul }}</p>
                                        <p class="text-ink-soft mt-0.5">{{ $n->pesan }}</p>
                                    </div>
                                @endif
                            @empty
                                <p class="text-xs text-ink-soft py-2 text-center">Belum ada notifikasi baru.</p>
                            @endforelse
                            <a href="{{ $notifikasiIndexUrl }}" wire:navigate class="block text-center text-xs font-semibold text-primary hover:underline rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                {{ $notifikasiIndexLabel }}
                            </a>
                        </div>
                    </div>

                    {{-- Chip Profil Pengguna --}}
                    <div class="hidden sm:flex items-center gap-2.5 pl-2 pr-3.5 py-1.5 rounded-full bg-white/80 ring-1 ring-primary/[0.06] shadow-soft">
                        <span class="w-7 h-7 rounded-full bg-gradient-to-br from-primary-mid to-primary-dark text-white text-xs font-bold flex items-center justify-center">
                            {{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="text-xs font-semibold text-ink">{{ auth()->user()->name }}</span>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button type="submit" variant="ghost" size="sm" icon="log-out" aria-label="Keluar" class="text-danger hover:bg-danger/10 hover:text-danger">
                            <span class="hidden sm:inline">Keluar</span>
                        </x-button>
                    </form>
                </div>
            </header>

            {{-- Konten Utama (padding 32px desktop / 16px mobile, max-w 1440px) --}}
            <main @class([
                'flex-1 max-w-[1440px] w-full mx-auto p-4 sm:p-6 lg:p-8',
                'pb-28 lg:pb-8' => auth()->user()?->hasRole('masyarakat') ?? false,
            ])>
                <x-toast />
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Navigasi Bawah Mobile + Aksi Cepat (khusus masyarakat) --}}
    @if (auth()->user()?->hasRole('masyarakat') ?? false)
    <nav
        x-data="{ sheetOpen: false, currentPath: window.location.pathname }"
        x-on:livewire:navigated.window="currentPath = window.location.pathname; sheetOpen = false"
        x-on:keydown.escape.window="sheetOpen = false"
        x-on:resize.window.debounce.150ms="if (window.innerWidth >= 1024) sheetOpen = false"
        x-effect="document.body.style.overflow = sheetOpen ? 'hidden' : ''"
        class="lg:hidden fixed inset-x-0 bottom-0 z-30"
        aria-label="Navigasi utama masyarakat"
    >
        {{-- Bottom Sheet Aksi Cepat --}}
        <div
            x-show="sheetOpen"
            x-cloak
            x-transition.opacity.duration.150ms
            class="fixed inset-0 z-40 bg-ink/40 backdrop-blur-sm"
            @click="sheetOpen = false"
            aria-hidden="true"
        ></div>

        <div
            x-show="sheetOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="translate-y-full opacity-0"
            class="fixed inset-x-0 bottom-0 z-50 max-h-[85dvh] overflow-y-auto overscroll-contain rounded-t-[28px] bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] shadow-lift ring-1 ring-primary/[0.06]"
            role="dialog"
            aria-modal="true"
            aria-label="Aksi cepat"
        >
            <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-primary/15"></div>

            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-heading text-lg font-bold tracking-tightest text-ink">Aksi Cepat</p>
                    <p class="text-xs text-ink-soft">Pilih layanan yang ingin Anda akses.</p>
                </div>
                <button
                    type="button"
                    @click="sheetOpen = false"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-primary-softer text-ink-soft hover:text-primary transition-colors cursor-pointer"
                    aria-label="Tutup aksi cepat"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3">
                <a href="{{ route('masyarakat.laporan.create') }}" wire:navigate class="group rounded-2xl bg-gradient-to-br from-primary to-primary-mid p-4 text-white shadow-green active:scale-[0.98] transition-transform">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white/15">
                        <i data-lucide="plus-circle" class="w-5 h-5"></i>
                    </span>
                    <span class="mt-3 block font-heading text-sm font-bold">Buat Laporan</span>
                    <span class="mt-0.5 block text-[11px] text-white/75">Laporkan masalah di sekitar</span>
                </a>

                <a href="{{ route('masyarakat.surat.index') }}" wire:navigate class="group rounded-2xl bg-primary-softer p-4 ring-1 ring-primary/[0.08] active:scale-[0.98] transition-transform">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white text-primary ring-1 ring-primary/10">
                        <i data-lucide="file-text" class="w-5 h-5"></i>
                    </span>
                    <span class="mt-3 block font-heading text-sm font-bold text-ink">Ajukan Surat</span>
                    <span class="mt-0.5 block text-[11px] text-ink-soft">Layanan surat digital desa</span>
                </a>

                <a href="{{ route('masyarakat.peta.index') }}" wire:navigate class="group rounded-2xl bg-primary-softer p-4 ring-1 ring-primary/[0.08] active:scale-[0.98] transition-transform">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white text-info ring-1 ring-info/10">
                        <i data-lucide="map" class="w-5 h-5"></i>
                    </span>
                    <span class="mt-3 block font-heading text-sm font-bold text-ink">Peta Laporan</span>
                    <span class="mt-0.5 block text-[11px] text-ink-soft">Lihat sebaran laporan desa</span>
                </a>

                <a href="{{ route('masyarakat.notifikasi.index') }}" wire:navigate class="group relative rounded-2xl bg-primary-softer p-4 ring-1 ring-primary/[0.08] active:scale-[0.98] transition-transform">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white text-warning ring-1 ring-warning/10">
                        <i data-lucide="bell" class="w-5 h-5"></i>
                    </span>
                    <span class="mt-3 block font-heading text-sm font-bold text-ink">Notifikasi</span>
                    <span class="mt-0.5 block text-[11px] text-ink-soft">Pembaruan laporan &amp; surat</span>
                    @if (($unreadCount ?? 0) > 0)
                        <span class="absolute right-3 top-3 inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-danger text-white text-[10px] font-bold tabular-nums">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>
            </div>
        </div>

        {{-- Bar Navigasi Bawah --}}
        <div class="border-t border-primary/[0.08] bg-white/90 backdrop-blur-2xl backdrop-saturate-150 shadow-[0_-10px_30px_-20px_rgba(16,24,40,0.35)] pb-[env(safe-area-inset-bottom)]">
            <div class="grid grid-cols-5 items-end max-w-lg mx-auto px-2">
                <a
                    href="{{ route('masyarakat.dashboard') }}"
                    wire:navigate
                    :aria-current="currentPath === '/masyarakat/dashboard' ? 'page' : null"
                    class="flex flex-col items-center gap-1 py-2.5 text-[10.5px] font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    :class="currentPath === '/masyarakat/dashboard' ? 'text-primary' : 'text-ink-muted'"
                >
                    <span class="inline-flex items-center justify-center w-9 h-7 rounded-full transition-colors" :class="currentPath === '/masyarakat/dashboard' ? 'bg-primary-light' : ''">
                        <i data-lucide="layout-dashboard" class="w-[18px] h-[18px]"></i>
                    </span>
                    <span>Beranda</span>
                </a>

                <a
                    href="{{ route('masyarakat.laporan-saya.index') }}"
                    wire:navigate
                    :aria-current="currentPath.startsWith('/masyarakat/laporan-saya') ? 'page' : null"
                    class="flex flex-col items-center gap-1 py-2.5 text-[10.5px] font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    :class="currentPath.startsWith('/masyarakat/laporan-saya') ? 'text-primary' : 'text-ink-muted'"
                >
                    <span class="inline-flex items-center justify-center w-9 h-7 rounded-full transition-colors" :class="currentPath.startsWith('/masyarakat/laporan-saya') ? 'bg-primary-light' : ''">
                        <i data-lucide="clipboard-list" class="w-[18px] h-[18px]"></i>
                    </span>
                    <span>Laporan</span>
                </a>

                <div class="flex justify-center">
                    <button
                        type="button"
                        @click="sheetOpen = true"
                        :aria-expanded="sheetOpen.toString()"
                        class="group -mt-6 flex flex-col items-center gap-1 cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        aria-label="Buka aksi cepat"
                    >
                        <span class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-gradient-to-br from-primary to-primary-mid text-white shadow-button ring-4 ring-canvas transition-transform duration-150 group-active:scale-95">
                            <i data-lucide="plus" class="w-6 h-6"></i>
                        </span>
                        <span class="text-[10.5px] font-semibold text-primary">Buat</span>
                    </button>
                </div>

                {{-- FR-15 — Bottom bar menampilkan Pengajuan Surat; Peta Laporan tetap di sidebar. --}}
                <a
                    href="{{ route('masyarakat.pengajuan.index') }}"
                    wire:navigate
                    :aria-current="currentPath.startsWith('/masyarakat/pengajuan-surat') ? 'page' : null"
                    class="flex flex-col items-center gap-1 py-2.5 text-[10.5px] font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    :class="currentPath.startsWith('/masyarakat/pengajuan-surat') ? 'text-primary' : 'text-ink-muted'"
                >
                    <span class="inline-flex items-center justify-center w-9 h-7 rounded-full transition-colors" :class="currentPath.startsWith('/masyarakat/pengajuan-surat') ? 'bg-primary-light' : ''">
                        <i data-lucide="file-check" class="w-[18px] h-[18px]"></i>
                    </span>
                    <span>Pengajuan</span>
                </a>

                <a
                    href="{{ route('masyarakat.profil.index') }}"
                    wire:navigate
                    :aria-current="currentPath.startsWith('/masyarakat/profil') ? 'page' : null"
                    class="flex flex-col items-center gap-1 py-2.5 text-[10.5px] font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    :class="currentPath.startsWith('/masyarakat/profil') ? 'text-primary' : 'text-ink-muted'"
                >
                    <span class="inline-flex items-center justify-center w-9 h-7 rounded-full transition-colors" :class="currentPath.startsWith('/masyarakat/profil') ? 'bg-primary-light' : ''">
                        <i data-lucide="user-round" class="w-[18px] h-[18px]"></i>
                    </span>
                    <span>Profil</span>
                </a>
            </div>
        </div>
    </nav>
    @endif

    @livewireScripts
    @stack('scripts')
</body>
</html>
