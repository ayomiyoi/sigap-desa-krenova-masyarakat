@props([
    'title' => null,
    'subtitle' => null,
    'flush' => false,
    'interactive' => false,
])

<div {{ $attributes->merge([
    'class' => 'bg-white/90 rounded-2xl shadow-soft ring-1 ring-black/[0.03] overflow-hidden'
        .($interactive ? ' transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift' : ''),
]) }}>
    @if ($title || isset($actions))
        <div class="px-4 sm:px-6 py-4 border-b border-primary/[0.06] flex flex-wrap items-center justify-between gap-3">
            <div>
                @if ($title)
                    <h3 class="font-heading text-[18px] font-bold tracking-tightest text-ink">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-ink-soft mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div @class(['p-4 sm:p-6' => ! $flush])>
        {{ $slot }}
    </div>
</div>
