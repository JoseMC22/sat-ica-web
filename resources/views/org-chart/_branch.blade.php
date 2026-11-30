@php
    /*
     | Recursive public organigrama branch (S9) — artboard 04 markup:
     | `li > div.unit(.root) > span.unit-avatar + div(b, span.role)` and
     | `ul.children` for the dependencias, drawn in full (no folded <details>).
     |
     | Contract: $unit (one node of OrgChartService::tree()), $level (1 = root).
     |
     | Accessibility contract:
     |  * every unit name is a <b> carrying the id that labels its own
     |    sub-branch <ul> (aria-labelledby), so a screen reader announces which
     |    unit a nested list belongs to;
     |  * contact links keep their own aria-label and live inside the unit body;
     |  * the artboard draws no per-level headings, so the only page-level
     |    heading stays the <h1> of the page.
     */
    $headingId = 'org-unit-' . $unit['id'];
    $children = $unit['children'];
    $childLevel = $level + 1;
    $phoneHref = is_string($unit['phone']) ? preg_replace('/[^0-9+]/', '', $unit['phone']) : '';

    // Artboard avatar shows two-letter initials; used when the unit has no photo.
    $nameParts = preg_split('/\s+/u', trim((string) $unit['name'])) ?: [];
    $initials = '';

    if (count($nameParts) === 1) {
        $initials = mb_strtoupper(mb_substr($nameParts[0], 0, 2));
    } else {
        foreach (array_slice($nameParts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }

    $initials = $initials !== '' ? $initials : '?';

    $headLabel = trim(implode(' — ', array_filter([
        is_string($unit['head_title'] ?? null) ? $unit['head_title'] : null,
        is_string($unit['head_name'] ?? null) ? $unit['head_name'] : null,
    ], static fn (?string $value): bool => $value !== null && $value !== '')));
@endphp

<li>
    <div class="unit{{ $level === 1 ? ' root' : '' }}">
        @if (filled($unit['photo_url']))
            <span class="unit-avatar overflow-hidden">
                <img src="{{ $unit['photo_url'] }}"
                     alt="Fotografía de {{ $unit['name'] }}"
                     width="48"
                     height="48"
                     loading="lazy"
                     decoding="async"
                     class="size-full object-cover">
            </span>
        @else
            <span class="unit-avatar" aria-hidden="true">{{ $initials }}</span>
        @endif

        <div class="flex flex-col gap-1">
            <b id="{{ $headingId }}">{{ $unit['name'] }}</b>

            @if ($headLabel !== '')
                <span class="role">{{ $headLabel }}</span>
            @endif

            @if (filled($unit['email']) || (filled($unit['phone']) && $phoneHref !== ''))
                <ul class="flex flex-wrap gap-4">
                    @if (filled($unit['email']))
                        <li>
                            <a href="mailto:{{ $unit['email'] }}"
                               aria-label="Escribir un correo a {{ $unit['name'] }}"
                               class="inline-flex rounded text-fluid-sm font-medium text-brand-800 underline-offset-4 hover:underline">
                                {{ $unit['email'] }}
                            </a>
                        </li>
                    @endif

                    @if (filled($unit['phone']) && $phoneHref !== '')
                        <li>
                            <a href="tel:{{ $phoneHref }}"
                               aria-label="Llamar por teléfono a {{ $unit['name'] }}"
                               class="inline-flex rounded text-fluid-sm font-medium text-brand-800 underline-offset-4 hover:underline">
                                {{ $unit['phone'] }}
                            </a>
                        </li>
                    @endif
                </ul>
            @endif
        </div>
    </div>

    @if ($children !== [])
        <ul class="children" aria-labelledby="{{ $headingId }}">
            @foreach ($children as $child)
                @include('org-chart._branch', ['unit' => $child, 'level' => $childLevel])
            @endforeach
        </ul>
    @endif
</li>
