@props([
    'level' => 2,
    'eyebrow' => null,
    'lead' => null,
    'id' => null,
    'align' => 'start',
])

@php
    /*
     | Section heading with an optional eyebrow and lead paragraph. The heading
     | level is clamped to 2-6: the page owns its single <h1>, so sections never
     | emit another one. `id` lets the containing <section aria-labelledby>
     | reference the heading.
     */
    $level = max(2, min(6, (int) $level));
@endphp

<div @class([
    'flex flex-col gap-3',
    'items-center text-center' => $align === 'center',
])>
    @if (filled($eyebrow))
        <p class="text-fluid-sm font-semibold uppercase tracking-widest text-brand-700">{{ $eyebrow }}</p>
    @endif

    <h{{ $level }} @if (filled($id)) id="{{ $id }}" @endif class="text-fluid-title font-bold text-balance text-ink-900">{{ $slot }}</h{{ $level }}>

    @if (filled($lead))
        <p class="max-w-prose text-fluid-lead text-ink-700">{{ $lead }}</p>
    @endif
</div>
