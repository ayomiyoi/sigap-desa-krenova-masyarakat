@props([
    'label' => null,
    'name',
    'value' => null,
    'rows' => 4,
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

    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        {{ $attributes->merge([
            'class' => 'w-full p-4 rounded-2xl bg-white/90 text-sm text-ink placeholder-ink-muted ring-1 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-all '
                .($errors->has($dotName) ? 'ring-danger/50' : 'ring-primary/[0.12]'),
        ]) }}
    >{{ old($dotName, $value) }}</textarea>

    @if ($helper)
        <p class="mt-1.5 text-xs text-ink-soft">{{ $helper }}</p>
    @endif

    @error($dotName)
        <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
    @enderror
</div>
