@props([
    'variant' => 'primary', // primary | secondary | outline | ghost | danger
    'size' => 'md',         // sm | md | lg
    'href' => null,
    'type' => 'button',
    'navigate' => false,
    'icon' => null,
    'iconEnd' => null,
])

@php
    $variants = [
        'primary' => 'bg-gradient-to-r from-primary to-primary-mid text-white hover:from-primary-mid hover:to-primary-dark shadow-button focus-visible:ring-primary/30',
        'secondary' => 'bg-primary-light/80 text-primary hover:bg-primary-light ring-1 ring-primary/15 focus-visible:ring-primary/20',
        'outline' => 'bg-white/80 text-ink hover:bg-white ring-1 ring-primary/15 shadow-soft focus-visible:ring-primary/20',
        'ghost' => 'bg-transparent text-ink-soft hover:text-primary hover:bg-primary-light/60 focus-visible:ring-primary/20',
        'danger' => 'bg-danger text-white hover:bg-red-700 shadow-soft focus-visible:ring-danger/30',
    ];

    $sizes = [
        'sm' => 'h-8 px-3.5 text-xs gap-1.5',
        'md' => 'h-10 px-5 text-sm gap-2',
        'lg' => 'h-12 px-6 text-base gap-2.5',
    ];

    $iconMotion = static function (?string $name): string {
        return match ($name) {
            'plus', 'user-plus' => 'transition-transform duration-200 group-hover:rotate-90',
            'arrow-right' => 'transition-transform duration-200 group-hover:translate-x-0.5',
            default => '',
        };
    };

    $baseClass = 'group inline-flex items-center justify-center font-medium rounded-full transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none cursor-pointer active:scale-[0.98]';
    $classes = $baseClass.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($navigate) wire:navigate @endif {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4 shrink-0 {{ $iconMotion($icon) }}"></i>
        @endif
        {{ $slot }}
        @if ($iconEnd)
            <i data-lucide="{{ $iconEnd }}" class="w-4 h-4 shrink-0 {{ $iconMotion($iconEnd) }}"></i>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4 shrink-0 {{ $iconMotion($icon) }}"></i>
        @endif
        {{ $slot }}
        @if ($iconEnd)
            <i data-lucide="{{ $iconEnd }}" class="w-4 h-4 shrink-0 {{ $iconMotion($iconEnd) }}"></i>
        @endif
    </button>
@endif
