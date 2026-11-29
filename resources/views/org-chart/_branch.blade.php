@php
    /*
     | Recursive public organigrama branch (S9).
     |
     | Contract: $unit (one node of OrgChartService::tree()), $level (1 = root).
     |
     | Accessibility contract:
     |  * every node is an <article> labelled by its own heading;
     |  * every sub-branch <ul> is labelled by the heading of the unit it
     |    belongs to (aria-labelledby), so a screen reader announces the branch;
     |  * the heading level follows the tree level (h2 → h6), never skipping;
     |  * from the grandchild level on, dependencias are folded into native
     |    <details>/<summary>, which are keyboard accessible without JavaScript.
     */
    $headingLevel = min(6, $level + 2);
    $headingId = 'org-unit-' . $unit['id'];
    $children = $unit['children'];
    $childLevel = $level + 1;
    $phoneHref = is_string($unit['phone']) ? preg_replace('/[^0-9+]/', '', $unit['phone']) : '';
@endphp

<li>
    <x-card as="article" aria-labelledby="{{ $headingId }}">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            @if (filled($unit['photo_url']))
                <img src="{{ $unit['photo_url'] }}"
                     alt="Fotografía de {{ $unit['name'] }}"
                     width="96"
                     height="96"
                     loading="lazy"
                     decoding="async"
                     class="size-24 shrink-0 rounded-lg border border-ink-200 object-cover">
            @endif

            <div class="flex flex-col gap-2">
                <h{{ $headingLevel }} id="{{ $headingId }}" class="text-fluid-lead font-semibold text-ink-900">
                    {{ $unit['name'] }}
                </h{{ $headingLevel }}>

                @if (filled($unit['qualified_id']))
                    <p class="text-fluid-sm text-ink-600">Identificador: {{ $unit['qualified_id'] }}</p>
                @endif

                @if (filled($unit['head_title']) || filled($unit['head_name']))
                    <p class="text-fluid-base text-ink-800">
                        @if (filled($unit['head_title']))
                            <span class="font-semibold">{{ $unit['head_title'] }}</span>
                        @endif
                        @if (filled($unit['head_title']) && filled($unit['head_name']))
                            &middot;
                        @endif
                        @if (filled($unit['head_name']))
                            <span>{{ $unit['head_name'] }}</span>
                        @endif
                    </p>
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
    </x-card>

    @if ($children !== [])
        @if ($childLevel >= 3)
            <details class="mt-3">
                <summary class="cursor-pointer rounded text-fluid-sm font-semibold text-brand-800 underline-offset-4 hover:underline">
                    Dependencias de {{ $unit['name'] }}
                </summary>

                <ul class="mt-3 space-y-4 border-l border-ink-200 pl-4" aria-labelledby="{{ $headingId }}">
                    @foreach ($children as $child)
                        @include('org-chart._branch', ['unit' => $child, 'level' => $childLevel])
                    @endforeach
                </ul>
            </details>
        @else
            <ul class="mt-3 space-y-4 border-l border-ink-200 pl-4" aria-labelledby="{{ $headingId }}">
                @foreach ($children as $child)
                    @include('org-chart._branch', ['unit' => $child, 'level' => $childLevel])
                @endforeach
            </ul>
        @endif
    @endif
</li>
