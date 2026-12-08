@props([
    'name' => 'Atlet',
    'size' => 'md',
])

@php
    $parts = preg_split('/\s+/', trim((string) $name)) ?: ['A'];
    $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));

    $palettes = [
        'bg-primary-container/15 text-primary ring-primary-container/30',
        'bg-secondary-container/60 text-on-secondary-container ring-secondary/20',
        'bg-tertiary-fixed text-on-tertiary-fixed-variant ring-tertiary/20',
        'bg-surface-container-high text-on-surface ring-outline-variant/40',
    ];
    $palette = $palettes[abs(crc32((string) $name)) % count($palettes)];

    $sizeClasses = match ($size) {
        'sm' => 'w-9 h-9 rounded-full text-label-md',
        'lg' => 'w-14 h-14 rounded-2xl text-headline-sm',
        'xl' => 'w-16 h-16 rounded-2xl text-headline-md',
        default => 'w-10 h-10 rounded-full text-label-lg',
    };
@endphp

<div {{ $attributes->merge(['class' => "inline-flex items-center justify-center font-headline-sm font-bold shrink-0 ring-1 {$sizeClasses} {$palette}"]) }} aria-hidden="true">
    {{ $initials }}
</div>
