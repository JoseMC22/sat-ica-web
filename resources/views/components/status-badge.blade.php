@props([
    'variant' => 'info',
])

@php
    /*
     | Non-interactive status pill (draft/published/archived, zone states…).
     | Colour is never the only cue: the label text always carries the meaning,
     | and the dot is decorative. Use `role="status"` on the call site when the
     | badge is updated live by an HTMX swap.
     */
    $variants = [
        'info' => 'border-brand-200 bg-brand-50 text-brand-800',
        'success' => 'border-accent-200 bg-accent-50 text-accent-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        'danger' => 'border-red-200 bg-red-50 text-red-800',
        'neutral' => 'border-ink-300 bg-ink-100 text-ink-800',
    ];

    $classes = implode(' ', [
        'inline-flex items-center gap-2 rounded-full border px-3 py-1 text-fluid-sm font-semibold',
        $variants[$variant] ?? $variants['info'],
    ]);
@endphp

<span {{ $attributes->class($classes) }}>
    <span class="size-2 rounded-full bg-current" aria-hidden="true"></span>
    {{ $slot }}
</span>
