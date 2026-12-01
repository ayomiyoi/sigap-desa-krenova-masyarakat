@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'helper' => null,
])

@php
    $dotName = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
@endphp

<div>
    @if ($label)
        <label for="{{ $name }}" class="block text-xs font-semibold text-ink mb-1.5">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($dotName, $value) }}"
        @if ($required) required @endif
        {{ $attributes->merge([
            'class' => 'w-full h-10 px-4 rounded-full bg-white/90 text-sm text-ink placeholder-ink-muted ring-1 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-all '
                .($errors->has($dotName) ? 'ring-danger/50' : 'ring-primary/[0.12]'),
        ]) }}
    >

    @if ($helper)
        <p class="mt-1.5 text-xs text-ink-soft">{{ $helper }}</p>
    @endif

    @error($dotName)
        <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
    @enderror
</div>
