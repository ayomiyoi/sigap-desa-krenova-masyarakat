@props([
    'name' => null,
    'show' => false,
    'onClose' => 'closeModals',
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'lg', // sm | md | lg | xl | 2xl
])

@php
    $widths = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        '4xl' => 'max-w-4xl',
    ];
    $maxWidthClass = $widths[$maxWidth] ?? $widths['lg'];
    $modalId = 'modal-'.\Illuminate\Support\Str::slug($name ?? 'livewire').'-'.uniqid();
    $titleId = $modalId.'-title';
    $subtitleId = $modalId.'-subtitle';
@endphp

@if ($name)
    <div
        x-data="{ open: false }"
        x-on:open-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = true"
        x-on:close-modal.window="if (!$event.detail || $event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = false"
        x-on:keydown.escape.window="open = false"
        x-show="open"
        x-cloak
        x-effect="if (open) { $nextTick(() => $refs.modalPanel?.focus({ preventScroll: true })) }"
        :data-modal-open="open ? '' : null"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 overflow-y-auto overscroll-contain px-4 py-4 sm:px-6 sm:py-6 flex items-center justify-center"
        role="dialog"
        aria-modal="true"
        @if ($title) aria-labelledby="{{ $titleId }}" @endif
        @if ($subtitle) aria-describedby="{{ $subtitleId }}" @endif
    >
        <div x-show="open" @click="open = false" class="fixed inset-0 bg-ink/30 backdrop-blur-sm" aria-hidden="true"></div>
        <div
            x-ref="modalPanel"
            tabindex="-1"
            @click.stop
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 sm:scale-[0.98]"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 sm:scale-[0.98]"
            class="relative w-full {{ $maxWidthClass }} max-h-[calc(100dvh-2rem)] sm:max-h-[85dvh] bg-white/90 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.06] rounded-2xl shadow-lift overflow-hidden my-auto flex flex-col focus:outline-none"
        >
            @if ($title)
                <div class="px-5 py-4 sm:px-6 border-b border-primary/[0.06] flex items-start justify-between gap-4 shrink-0">
                    <div class="min-w-0">
                        <h3 id="{{ $titleId }}" class="font-heading text-base font-bold tracking-tightest text-ink">{{ $title }}</h3>
                        @if ($subtitle)
                            <p id="{{ $subtitleId }}" class="text-xs text-ink-soft mt-0.5">{{ $subtitle }}</p>
                        @endif
                    </div>
                    <button type="button" @click="open = false" class="w-8 h-8 rounded-full inline-flex items-center justify-center text-ink-soft hover:text-primary hover:bg-primary-light/60 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary shrink-0" aria-label="Tutup modal">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif
            <div class="p-5 sm:p-6 overflow-y-auto overscroll-contain">{{ $slot }}</div>
        </div>
    </div>
@elseif ($show)
    <div
        x-data
        x-init="$nextTick(() => $refs.modalPanel?.focus({ preventScroll: true }))"
        x-on:keydown.escape.window="$wire.{{ $onClose }}()"
        data-modal-open
        class="fixed inset-0 z-50 overflow-y-auto overscroll-contain px-4 py-4 sm:px-6 sm:py-6 flex items-center justify-center"
        role="dialog"
        aria-modal="true"
        @if ($title) aria-labelledby="{{ $titleId }}" @endif
        @if ($subtitle) aria-describedby="{{ $subtitleId }}" @endif
    >
        <div wire:click="{{ $onClose }}" class="fixed inset-0 bg-ink/30 backdrop-blur-sm" aria-hidden="true"></div>
        <div
            x-ref="modalPanel"
            tabindex="-1"
            class="relative w-full {{ $maxWidthClass }} max-h-[calc(100dvh-2rem)] sm:max-h-[85dvh] bg-white/90 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.06] rounded-2xl shadow-lift overflow-hidden my-auto flex flex-col focus:outline-none"
        >
            @if ($title)
                <div class="px-5 py-4 sm:px-6 border-b border-primary/[0.06] flex items-start justify-between gap-4 shrink-0">
                    <div class="min-w-0">
                        <h3 id="{{ $titleId }}" class="font-heading text-base font-bold tracking-tightest text-ink">{{ $title }}</h3>
                        @if ($subtitle)
                            <p id="{{ $subtitleId }}" class="text-xs text-ink-soft mt-0.5">{{ $subtitle }}</p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="{{ $onClose }}"
                        class="w-8 h-8 rounded-full inline-flex items-center justify-center text-ink-soft hover:text-primary hover:bg-primary-light/60 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary shrink-0"
                        aria-label="Tutup modal"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif
            <div class="p-5 sm:p-6 overflow-y-auto overscroll-contain">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
