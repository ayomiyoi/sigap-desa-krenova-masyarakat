@persist('kades-sidebar')
@php
    use App\Enums\LaporanStatus;
    use App\Enums\SuratStatus;
    use App\Models\Laporan;
    use App\Models\Notifikasi;
    use App\Models\Surat;
    use Illuminate\Support\Facades\Cache;
    use Illuminate\Support\Facades\Storage;

    $kadesId = auth()->id();
    $kadesCounts = Cache::remember("kades_sidebar_counts_{$kadesId}", 60, static function () use ($kadesId): array {
        return [
            'laporan' => Laporan::query()->where('status', LaporanStatus::DIAJUKAN_KE_KADES->value)->count(),
            'peninjauan' => Laporan::query()->where('status', LaporanStatus::DITINJAU_ULANG->value)->count(),
            'surat' => Surat::query()->where('status', SuratStatus::MENUNGGU_KADES->value)->count(),
            'notifikasi' => $kadesId
                ? Notifikasi::query()->where('user_id', $kadesId)->whereNull('read_at')->count()
                : 0,
        ];
    });

    $sidebarLogoPath = pengaturan('logo');
    $sidebarLogoUrl = ($sidebarLogoPath && Storage::disk('public')->exists($sidebarLogoPath))
        ? Storage::disk('public')->url($sidebarLogoPath)
        : null;
    $sidebarNamaDesa = pengaturan('nama_desa', 'Desa Sigap');

    $menuGroups = [
        'UTAMA' => [
            ['label' => 'Dashboard', 'href' => route('kades.dashboard'), 'match' => "currentPath === '/kades'", 'icon' => 'layout-dashboard', 'badge' => 0],
            ['label' => 'Pengajuan Laporan', 'href' => route('kades.laporan.index'), 'match' => "currentPath.startsWith('/kades/laporan') && !currentSearch.includes('view=map')", 'icon' => 'clipboard-check', 'badge' => $kadesCounts['laporan']],
            ['label' => 'Peninjauan Ulang', 'href' => route('kades.peninjauan.index'), 'match' => "currentPath.startsWith('/kades/peninjauan')", 'icon' => 'rotate-ccw', 'badge' => $kadesCounts['peninjauan']],
            ['label' => 'Persetujuan Surat', 'href' => route('kades.surat.index'), 'match' => "currentPath.startsWith('/kades/surat')", 'icon' => 'file-signature', 'badge' => $kadesCounts['surat']],
        ],
        'MONITORING' => [
            ['label' => 'Peta Laporan Desa', 'href' => route('kades.laporan.index', ['view' => 'map']), 'match' => "currentPath.startsWith('/kades/laporan') && currentSearch.includes('view=map')", 'icon' => 'map-pin', 'badge' => 0],
            ['label' => 'Statistik Desa', 'href' => route('kades.statistik.index'), 'match' => "currentPath.startsWith('/kades/statistik')", 'icon' => 'bar-chart-3', 'badge' => 0],
        ],
        'KONTEN DESA' => [
            ['label' => 'Informasi Desa', 'href' => route('kades.informasi.index'), 'match' => "currentPath.startsWith('/kades/informasi')", 'icon' => 'newspaper', 'badge' => 0],
            ['label' => 'Data Masyarakat', 'href' => route('kades.masyarakat.index'), 'match' => "currentPath.startsWith('/kades/masyarakat')", 'icon' => 'users', 'badge' => 0],
        ],
        'AKUN' => [
            ['label' => 'Profil', 'href' => route('kades.profil.edit'), 'match' => "currentPath.startsWith('/kades/profil')", 'icon' => 'user-cog', 'badge' => 0],
            ['label' => 'Notifikasi', 'href' => route('kades.notifikasi.index'), 'match' => "currentPath.startsWith('/kades/notifikasi')", 'icon' => 'bell', 'badge' => $kadesCounts['notifikasi']],
        ],
    ];
@endphp

<div
    x-data="{
        sidebarCollapsed: false,
        mobileOpen: false,
        currentPath: window.location.pathname,
        currentSearch: window.location.search
    }"
    x-on:toggle-admin-sidebar.window="mobileOpen = !mobileOpen"
    x-on:keydown.escape.window="mobileOpen = false"
    x-on:resize.window.debounce.150ms="if (window.innerWidth >= 1024) mobileOpen = false"
    x-on:livewire:navigated.window="currentPath = window.location.pathname; currentSearch = window.location.search; mobileOpen = false"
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
        id="kades-sidebar"
        aria-label="Menu navigasi kepala desa"
        :class="[
            sidebarCollapsed ? 'lg:w-[84px]' : 'lg:w-[272px]',
            mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        ]"
        class="fixed lg:sticky top-0 left-0 z-50 h-screen w-[272px] shrink-0 bg-white/75 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.06] shadow-glass flex flex-col transition-all duration-200"
    >
        {{-- Brand Header Kepala Desa --}}
        <div class="h-[76px] px-5 border-b border-primary/[0.06] flex items-center justify-between gap-2">
            <a href="{{ route('kades.dashboard') }}" wire:navigate class="flex items-center gap-2.5 overflow-hidden" aria-label="Dashboard Kepala Desa SIGAP">
                @if ($sidebarLogoUrl)
                    <img src="{{ $sidebarLogoUrl }}" alt="Logo {{ $sidebarNamaDesa }}" class="w-9 h-9 rounded-[12px] object-contain bg-white ring-1 ring-primary/15 shrink-0">
                @else
                    <span class="w-9 h-9 rounded-[12px] bg-gradient-to-br from-primary-mid to-primary-dark text-white flex items-center justify-center shadow-green shrink-0">
                        <i data-lucide="crown" class="w-4 h-4"></i>
                    </span>
                @endif
                <span x-show="!sidebarCollapsed" class="flex flex-col leading-none min-w-0">
                    <span class="font-heading font-extrabold tracking-tightest text-base text-ink flex items-center gap-1.5">
                        SIGAP
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-primary-light text-primary text-[10px] font-bold">
                            <i data-lucide="crown" class="w-2.5 h-2.5"></i>
                            Kades
                        </span>
                    </span>
                    <span class="text-[11px] font-medium text-ink-soft truncate max-w-[140px] mt-0.5">{{ $sidebarNamaDesa }}</span>
                </span>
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

        {{-- Navigasi Menu Kepala Desa --}}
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
