@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => 'Data yang ditambahkan akan tampil di sini.',
])

<div class="py-12 px-6 text-center">
    <div class="mx-auto w-12 h-12 rounded-[14px] bg-primary-light/70 ring-1 ring-primary/15 flex items-center justify-center text-primary mb-3.5">
        <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
    </div>
    <h4 class="font-heading text-sm font-bold tracking-tightest text-ink">{{ $title }}</h4>
    <p class="mt-1 text-xs text-ink-soft max-w-sm mx-auto leading-relaxed">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
