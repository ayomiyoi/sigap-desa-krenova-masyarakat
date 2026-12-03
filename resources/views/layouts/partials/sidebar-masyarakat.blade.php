@persist('masyarakat-sidebar')
@php
    $sidebarLogoPath = pengaturan('logo');
    $sidebarLogoUrl = ($sidebarLogoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($sidebarLogoPath))
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($sidebarLogoPath)
        : null;
    $sidebarNamaDesa = pengaturan('nama_desa', 'SIGAP');

    $unreadNotifikasiCount = \App\Models\Notifikasi::query()
        ->where('user_id', auth()->id())
        ->whereNull('read_at')
        ->count();

    $menuGroups = [
        'UTAMA' => [
            ['label' => 'Dashboard', 'href' => route('masyarakat.dashboard'), 'match' => "currentPath === '/masyarakat/dashboard'", 'icon' => 'layout-dashboard', 'badge' => 0],
            ['label' => 'Buat Laporan', 'href' => route('masyarakat.laporan.create'), 'match' => "currentPath.startsWith('/masyarakat/laporan/create')", 'icon' => 'plus-circle', 'badge' => 0],
            ['label' => 'Laporan Saya', 'href' => route('masyarakat.laporan-saya.index'), 'match' => "currentPath.startsWith('/masyarakat/laporan-saya')", 'icon' => 'clipboard-list', 'badge' => 0],
            ['label' => 'Peta Laporan', 'href' => route('masyarakat.peta.index'), 'match' => "currentPath.startsWith('/masyarakat/peta')", 'icon' => 'map-pin', 'badge' => 0],
        ],
        'LAYANAN SURAT' => [
            ['label' => 'Katalog Surat', 'href' => route('masyarakat.surat.index'), 'match' => "currentPath.startsWith('/masyarakat/surat')", 'icon' => 'file-text', 'badge' => 0],
            ['label' => 'Status Pengajuan', 'href' => route('masyarakat.pengajuan.index'), 'match' => "currentPath.startsWith('/masyarakat/pengajuan-surat')", 'icon' => 'file-check', 'badge' => 0],
            ['label' => 'Arsip Surat', 'href' => route('masyarakat.arsip.index'), 'match' => "currentPath.startsWith('/masyarakat/arsip-surat')", 'icon' => 'archive', 'badge' => 0],
        ],
        'AKUN' => [
            ['label' => 'Profil', 'href' => route('masyarakat.profil.index'), 'match' => "currentPath.startsWith('/masyarakat/profil')", 'icon' => 'user-cog', 'badge' => 0],
            ['label' => 'Notifikasi', 'href' => route('masyarakat.notifikasi.index'), 'match' => "currentPath.startsWith('/masyarakat/notifikasi')", 'icon' => 'bell', 'badge' => $unreadNotifikasiCount],
        ],
    ];
@endphp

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
        aria-hidden="true"
        class="fixed inset-0 z-40 bg-ink/25 backdrop-blur-sm lg:hidden"
    ></div>

    <aside
        id="masyarakat-sidebar"
        aria-label="Menu navigasi masyarakat"
        :class="[
            sidebarCollapsed ? 'lg:w-[84px]' : 'lg:w-[272px]',
            mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        ]"
        class="fixed lg:sticky top-0 left-0 z-50 h-screen w-[272px] shrink-0 bg-white/75 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.06] shadow-glass flex flex-col transition-all duration-200"
    >
        {{-- Header Brand Sidebar (76px) --}}
        <div class="h-[76px] px-5 border-b border-primary/[0.06] flex items-center justify-between gap-2">
            <a href="{{ route('masyarakat.dashboard') }}" wire:navigate class="flex items-center overflow-hidden" aria-label="Dashboard Masyarakat SIGAP">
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

        {{-- Navigasi Menu Masyarakat --}}
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-5">
            @foreach ($menuGroups as $groupLabel => $items)
                <div>
                    <p x-show="!sidebarCollapsed" class="px-3 mb-2 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">
                        {{ $groupLabel }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($items as $menu)
                            <a
                                href="{{ $menu['href'] }}"
                                wire:navigate
                                :class="{{ $menu['match'] }}
                                    ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green font-semibold'
                                    : 'text-ink-soft hover:bg-primary-light/60 hover:text-primary font-medium'"
                                :aria-current="{{ $menu['match'] }} ? 'page' : null"
                                :aria-label="sidebarCollapsed ? '{{ $menu['label'] }}' : null"
                                :title="sidebarCollapsed ? '{{ $menu['label'] }}' : null"
                                class="group flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-[12px] text-sm transition-all duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <i data-lucide="{{ $menu['icon'] }}" class="w-[18px] h-[18px] shrink-0"></i>
                                    <span x-show="!sidebarCollapsed" class="truncate">{{ $menu['label'] }}</span>
                                </span>

                                <span x-show="!sidebarCollapsed" class="flex items-center gap-1.5 shrink-0">
                                    @if (($menu['badge'] ?? 0) > 0)
                                        <span
                                            :class="{{ $menu['match'] }}
                                                ? 'bg-white/20 text-white'
                                                : 'bg-primary-light text-primary'"
                                            class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                                        >
                                            {{ $menu['badge'] }}
                                        </span>
                                    @endif
                                    <span
                                        x-show="{{ $menu['match'] }}"
                                        x-cloak
                                        class="w-2 h-2 rounded-full bg-secondary ring-2 ring-secondary/40 shrink-0"
                                    ></span>
                                </span>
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
