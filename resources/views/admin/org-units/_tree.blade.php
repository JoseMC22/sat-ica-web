@php
    /*
     | Recursive admin organigrama tree (S3, S4, S9).
     |
     | Contract: $nodes (one level of OrgUnitController::index()'s decorated
     | tree), $parentId (null on the root level), $level, $selectedId,
     | $branchHidden (id => bool), $filterActive, $query (search/estado, so the
     | selection links keep the filters).
     |
     | Drag & drop contract (resources/js/app.js): every <ul> carries
     | data-sortable-org, data-org-reorder-url, data-org-parent-id and
     | data-org-level; every <li> carries data-org-id; inside the row container
     | (`li > div`) live the data-org-position label and the
     | [data-org-drag-handle] handle the listener binds to. The ↑/↓ arrows are
     | the keyboard equivalent: they post to admin.org-units.move with the
     | parent of this level and position = current index ∓ 1.
     |
     | While a filter is active the handle is not marked as a drag handle: the
     | rendered list is a subset, so sending it to admin.org-units.reorder would
     | be rejected by the server. Ordering with the arrows stays exact because
     | the position comes from the complete level.
     */
@endphp

<ul class="org-tree{{ $level > 1 ? ' org-children' : '' }}"
    data-sortable-org
    data-org-reorder-url="{{ route('admin.org-units.reorder') }}"
    data-org-parent-id="{{ $parentId ?? '' }}"
    data-org-level="{{ $level }}"
    @if ($level === 1)
        aria-label="Unidades del organigrama"
    @else
        aria-labelledby="org-unit-label-{{ $parentId }}"
    @endif>
    @foreach ($nodes as $node)
        @php
            $id = (int) $node['id'];

            $position    = (int) $node['position'];
            $siblings    = (int) $node['siblings'];
            $isSelected  = $selectedId === $id;
            $isPublished = (bool) $node['published'];
            $isHidden    = $isPublished && ($branchHidden[$id] ?? false);

            // Artboard avatar: two-letter initials of the unit name.
            $nameParts = preg_split('/\s+/u', trim((string) $node['name'])) ?: [];
            $initials  = '';

            if (count($nameParts) === 1) {
                $initials = mb_strtoupper(mb_substr($nameParts[0], 0, 2));
            } else {
                foreach (array_slice($nameParts, 0, 2) as $part) {
                    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
                }
            }

            $initials = $initials !== '' ? $initials : '?';

            // "Cargo · Responsable" only when there is something to print.
            $role = implode(' · ', array_filter(
                [$node['head_title'] ?? null, $node['head_name'] ?? null],
                static fn (mixed $value): bool => is_string($value) && $value !== '',
            ));

            $selectionQuery = array_merge($query, ['unidad' => $id]);
        @endphp

        <li data-org-id="{{ $id }}">
            <div class="org-row{{ $isSelected ? ' is-selected' : '' }}" @if ($isSelected) aria-current="true" @endif>
                <span class="org-handle"
                      @if (! $filterActive) data-org-drag-handle @endif
                      aria-hidden="true"
                      title="{{ $filterActive ? 'El orden se edita sin filtros' : 'Arrastrar para reordenar' }}">&#x22ee;&#x22ee;</span>

                <span class="org-pos" data-org-position aria-hidden="true">{{ $position }}</span>

                <span class="org-avatar" aria-hidden="true">{{ $initials }}</span>

                <span class="org-what">
                    <a class="org-name" href="{{ route('admin.org-units.index', $selectionQuery) }}" id="org-unit-label-{{ $id }}">{{ $node['name'] }}</a>
                    @if ($role !== '')
                        <small>{{ $role }}</small>
                    @endif
                </span>

                @if (! $isPublished)
                    <span class="badge b-draft"><span class="dot"></span>Borrador</span>
                @elseif ($isHidden)
                    <span class="badge b-hidden" title="Su rama no está publicada: no aparece en el portal"><span class="dot"></span>Publicada oculta</span>
                @else
                    <span class="badge b-pub"><span class="dot"></span>Publicada</span>
                @endif

                <span class="org-acts">
                    <form method="POST" action="{{ route('admin.org-units.move') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $id }}">
                        <input type="hidden" name="parent_id" value="{{ $parentId ?? '' }}">
                        <input type="hidden" name="position" value="{{ max(0, $position - 2) }}">
                        @if ($selectedId !== null)
                            <input type="hidden" name="unidad" value="{{ $selectedId }}">
                        @endif
                        <button class="org-arrow" type="submit" aria-label="Subir {{ $node['name'] }} en su nivel" @disabled($position <= 1)>&uarr;</button>
                    </form>

                    <form method="POST" action="{{ route('admin.org-units.move') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $id }}">
                        <input type="hidden" name="parent_id" value="{{ $parentId ?? '' }}">
                        <input type="hidden" name="position" value="{{ $position }}">
                        @if ($selectedId !== null)
                            <input type="hidden" name="unidad" value="{{ $selectedId }}">
                        @endif
                        <button class="org-arrow" type="submit" aria-label="Bajar {{ $node['name'] }} en su nivel" @disabled($position >= $siblings)>&darr;</button>
                    </form>

                    <a class="org-edit" href="{{ route('admin.org-units.edit', $id) }}">Editar<span class="sr-only"> {{ $node['name'] }}</span></a>
                </span>
            </div>

            @if (($node['children'] ?? []) !== [])
                @include('admin.org-units._tree', [
                    'nodes' => $node['children'],
                    'parentId' => $id,
                    'level' => $level + 1,
                    'selectedId' => $selectedId,
                    'branchHidden' => $branchHidden,
                    'filterActive' => $filterActive,
                    'query' => $query,
                ])
            @endif
        </li>
    @endforeach
</ul>
