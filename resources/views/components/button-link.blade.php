@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    /*
     | Accessible call-to-action. Renders an <a> when `href` is present and a
     | <button> otherwise, so keyboard and screen-reader semantics never depend
     | on a role attribute. Variants keep WCAG 2.1 AA contrast (>= 4.5:1) and
     | the shared focus-visible ring.
     */
    $variants = [
        'primary' => 'bg-brand-700 text-white hover:bg-brand-800',
        'secondary' => 'border border-brand-700 bg-white text-brand-800 hover:bg-brand-50',
        'accent' => 'bg-accent-700 text-white hover:bg-accent-800',
        'ghost' => 'text-brand-800 underline underline-offset-4 hover:bg-brand-50',
        'onDark' => 'border border-white/80 bg-transparent text-white hover:bg-white/10',
    ];

    $sizes = [
        'sm' => 'px-3 py-2 text-fluid-sm',
        'md' => 'px-4 py-3 text-fluid-sm',
        'lg' => 'px-6 py-4 text-fluid-base',
    ];

    $classes = implode(' ', [
        'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition-colors',
        'focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-brand-700',
        'disabled:cursor-not-allowed disabled:opacity-60',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ]);
@endphp

@if (filled($href))
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
