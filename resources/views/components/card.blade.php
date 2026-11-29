@props([
    'as' => 'div',
    'heading' => null,
    'headingLevel' => 3,
])

@php
    /*
     | Content card used by the public modules (articles, news, advertising,
     | organigrama). The wrapper is a semantic element instead of a bare div
     | whenever the caller can afford it, and the heading level follows the
     | page outline so assistive technology never skips a level.
     */
    $allowedTags = ['div', 'article', 'section', 'li'];
    $tag = in_array($as, $allowedTags, true) ? $as : 'div';
    $level = max(2, min(6, (int) $headingLevel));
@endphp

<{{ $tag }} {{ $attributes->class('flex h-full flex-col gap-3 rounded-xl border border-ink-200 bg-white p-6 shadow-sm') }}>
    @if (filled($heading))
        <h{{ $level }} class="text-fluid-lead font-semibold text-ink-900">{{ $heading }}</h{{ $level }}>
    @endif

    <div class="flex-1 space-y-3 text-fluid-base text-ink-700">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="mt-1 flex flex-wrap items-center gap-3 border-t border-ink-200 pt-4">
            {{ $footer }}
        </div>
    @endisset
</{{ $tag }}>
