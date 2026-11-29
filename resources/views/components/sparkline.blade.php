@props([
    'values' => [12, 18, 15, 24, 21, 30, 36],
    'tone' => 'primary', // primary | light | secondary | info
])

@php
    $points = count($values) >= 2 ? array_values($values) : [10, 18, 14, 24, 22, 32];
    $min = min($points);
    $max = max($points);
    $range = max($max - $min, 1);
    $count = count($points);

    $coords = [];
    foreach ($points as $i => $val) {
        $x = round(($i / ($count - 1)) * 96 + 2, 2);
        $y = round(28 - (($val - $min) / $range) * 22, 2);
        $coords[] = [$x, $y];
    }

    $linePath = 'M '.implode(' L ', array_map(fn ($c) => $c[0].' '.$c[1], $coords));
    $lastX = $coords[$count - 1][0];
    $firstX = $coords[0][0];
    $areaPath = $linePath." L {$lastX} 32 L {$firstX} 32 Z";

    $strokeColor = match ($tone) {
        'light' => '#FFFFFF',
        'secondary' => '#7BA230',
        'info' => '#2563EB',
        default => '#1B5E3B',
    };
    $gradId = 'spark-'.uniqid();
@endphp

<svg viewBox="0 0 100 32" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => 'w-24 h-8 overflow-visible']) }} aria-hidden="true">
    <defs>
        <linearGradient id="{{ $gradId }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="{{ $strokeColor }}" stop-opacity="{{ $tone === 'light' ? '0.32' : '0.22' }}" />
            <stop offset="100%" stop-color="{{ $strokeColor }}" stop-opacity="0" />
        </linearGradient>
    </defs>
    <path d="{{ $areaPath }}" fill="url(#{{ $gradId }})" />
    <path d="{{ $linePath }}" stroke="{{ $strokeColor }}" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
</svg>
