@php
    /*
     | Recursive admin tree (S9).
     |
     | Contract: $nodes (adminTree level), $parentId (null for roots), $level,
     | $parents (id => indented label for the move form).
     |
     | The list is a SortableJS target: `data-sortable-org` opts in (the bundled
     | listener in resources/js/app.js binds nothing else), `data-org-reorder-url`
     | tells it where to POST and `data-org-parent-id` which parent is being
     | reordered. Every item is a `li[data-org-id]`; the visible position is the
     | `data-org-position` node refreshed after the swap. The move form is the
     | keyboard-accessible equivalent of dragging.
     */
@endphp

<ul data-sortable-org
    data-org-reorder-url="{{ route('admin.org-units.reorder') }}"
    data-org-parent-id="{{ $parentId ?? '' }}"
    data-org-level="{{ $level }}">
    @foreach ($nodes as $node)
        <li data-org-id="{{ $node['id'] }}">
            <div>
                <span data-org-drag-handle aria-hidden="true" title="Arrastrar para reordenar">&#x22ee;&#x22ee;</span>

                <span data-org-position>{{ $loop->iteration }}</span>

                <strong>{{ $node['name'] }}</strong>

                @if (filled($node['head_title']) || filled($node['head_name']))
                    <span>
                        {{ $node['head_title'] ?? '' }}
                        @if (filled($node['head_title']) && filled($node['head_name']))
                            &middot;
                        @endif
                        {{ $node['head_name'] ?? '' }}
                    </span>
                @endif

                <x-status-badge :variant="$node['published'] ? 'success' : 'neutral'">
                    {{ $node['published'] ? 'publicada' : 'borrador' }}
                </x-status-badge>

                <span>ruta {{ $node['path'] !== '' ? $node['path'] : '—' }}</span>

                <a href="{{ route('admin.org-units.edit', $node['id']) }}">Editar <span class="sr-only">{{ $node['name'] }}</span></a>

                <form method="POST" action="{{ route('admin.org-units.destroy', $node['id']) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit">Eliminar <span class="sr-only">{{ $node['name'] }}</span></button>
                </form>
            </div>

            <form method="POST" action="{{ route('admin.org-units.move') }}">
                @csrf
                <input type="hidden" name="id" value="{{ $node['id'] }}">

                <label for="move-parent-{{ $node['id'] }}">Depende de</label>
                <select id="move-parent-{{ $node['id'] }}" name="parent_id">
                    <option value="">Sin dependencia (raíz)</option>
                    @foreach ($parents as $parentOptionId => $parentOptionLabel)
                        <option value="{{ $parentOptionId }}" @selected((int) ($node['parent_id'] ?? 0) === (int) $parentOptionId)>
                            {{ $parentOptionLabel }}
                        </option>
                    @endforeach
                </select>

                <label for="move-position-{{ $node['id'] }}">Posición</label>
                <input id="move-position-{{ $node['id'] }}"
                       name="position"
                       type="number"
                       min="0"
                       value="{{ $node['order'] }}">

                <button type="submit">Mover <span class="sr-only">{{ $node['name'] }}</span></button>
            </form>

            @if ($node['children'] !== [])
                @include('admin.org-units._tree', [
                    'nodes' => $node['children'],
                    'parentId' => $node['id'],
                    'level' => $level + 1,
                    'parents' => $parents,
                ])
            @endif
        </li>
    @endforeach
</ul>
