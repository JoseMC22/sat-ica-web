<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MoveOrgUnitRequest;
use App\Http\Requests\ReorderOrgUnitsRequest;
use App\Http\Requests\StoreOrgUnitRequest;
use App\Http\Requests\UpdateOrgUnitRequest;
use App\Models\OrgUnit;
use App\Services\OrgChartService;
use App\Services\SecureFileUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Admin organizational chart (S9).
 *
 * Same discipline as the other admin modules (S3): every write goes through a
 * FormRequest (SafeInput + Spanish messages), the optional portrait through
 * App\Services\SecureFileUpload (strict MIME/magic-byte checks + WebP
 * re-encoding) and the hierarchy through App\Services\OrgChartService, which
 * owns cycle detection and the materialized path/depth columns.
 *
 * The drag & drop endpoints answer JSON for the bundled SortableJS listener
 * and redirect back for a no-JavaScript form submit.
 */
class OrgUnitController extends Controller
{
    /**
     * States accepted by the `estado` query parameter (S10).
     *
     * @var array<int, string>
     */
    private const ESTADOS = ['todas', 'publicadas', 'borrador', 'ocultas'];

    public function __construct(
        private readonly OrgChartService $chart,
        private readonly SecureFileUpload $uploads,
    ) {}

    /**
     * Hierarchical listing with the selected unit's file card (S2-S12).
     *
     * Everything the screen shows is derived here from
     * OrgChartService::adminTree(): the counts, the filtered tree (matching
     * units plus the ancestors that explain the hierarchy), the selection and
     * the sidebar data. The template only renders arrays.
     *
     * A unit is "published but hidden" with exactly the rule the public chart
     * applies: it is published and at least one ancestor is not (or no longer
     * exists).
     */
    public function index(Request $request): View
    {
        $search = $this->searchTerm($request);

        $estado = $request->query('estado');
        $estado = \is_string($estado) ? \mb_strtolower(\trim($estado)) : '';

        if (! \in_array($estado, self::ESTADOS, true)) {
            $estado = 'todas';
        }

        $requested   = $request->query('unidad');
        $requestedId = \is_numeric($requested) ? (int) $requested : null;

        $tree = $this->decorateBranch($this->chart->adminTree());

        /** @var array<int, array<string, mixed>> $flat */
        $flat = [];
        $this->flattenBranch($tree, $flat);

        /** @var array<int, bool> $branchHidden */
        $branchHidden = [];

        /** @var array<int, array<string, mixed>|null> $draftAncestor */
        $draftAncestor = [];

        foreach ($flat as $id => $node) {
            $chain  = $this->ancestorChain($id, $flat);
            $hidden = $chain['missing'];
            $draft  = null;

            foreach ($chain['list'] as $ancestor) {
                if ((bool) ($ancestor['published'] ?? false) === true) {
                    continue;
                }

                $hidden = true;
                // The chain is nearest first: the closest draft ancestor wins.
                $draft ??= $ancestor;
            }

            $branchHidden[$id]  = $hidden;
            $draftAncestor[$id] = $draft;
        }

        $counts = ['total' => \count($flat), 'published' => 0, 'draft' => 0, 'hidden' => 0];

        foreach ($flat as $id => $node) {
            if ((bool) ($node['published'] ?? false)) {
                $counts['published']++;

                if ($branchHidden[$id]) {
                    $counts['hidden']++;
                }

                continue;
            }

            $counts['draft']++;
        }

        /** @var array<int, array<int, int>> $byParent */
        $byParent = [];

        foreach ($flat as $id => $node) {
            $parentId = isset($node['parent_id']) && \is_numeric($node['parent_id'])
                ? (int) $node['parent_id']
                : 0;

            $byParent[$parentId][] = $id;
        }

        $filterActive = $search !== '' || $estado !== 'todas';

        /** @var array<int, bool> $matches */
        $matches = [];

        if ($filterActive) {
            foreach ($flat as $id => $node) {
                if (! $this->matchesEstado($node, $estado, $branchHidden[$id])) {
                    continue;
                }

                if ($search !== '' && ! $this->matchesSearch($node, $search)) {
                    continue;
                }

                $matches[$id] = true;
            }
        }

        $visible = $filterActive ? $this->pruneBranch($tree, $matches) : $tree;

        /** @var array<int, array<string, mixed>> $visibleFlat */
        $visibleFlat = [];
        $this->flattenBranch($visible, $visibleFlat);

        // Selection: `?unidad=` when that unit is on screen, first root otherwise (S5).
        $selectedId = $requestedId !== null && isset($visibleFlat[$requestedId]) ? $requestedId : null;

        if ($selectedId === null) {
            $first      = \reset($visible);
            $selectedId = \is_array($first) ? (int) ($first['id'] ?? 0) : null;
        }

        $query = [];

        if ($search !== '') {
            $query['search'] = $search;
        }

        if ($estado !== 'todas') {
            $query['estado'] = $estado;
        }

        return \view('admin.org-units.index', [
            'tree'         => $visible,
            'counts'       => $counts,
            'search'       => $search,
            'estado'       => $estado,
            'filterActive' => $filterActive,
            'selectedId'   => $selectedId,
            'branchHidden' => $branchHidden,
            'query'        => $query,
            'ficha'        => $selectedId !== null
                ? $this->fichaData($selectedId, $flat, $byParent, $branchHidden, $draftAncestor)
                : null,
        ]);
    }

    /**
     * Creation form.
     */
    public function create(): View
    {
        return \view('admin.org-units.create', [
            'unit'    => null,
            'parents' => $this->parentOptions(),
        ]);
    }

    /**
     * Store a new unit at the end of its parent's children.
     */
    public function store(StoreOrgUnitRequest $request): RedirectResponse
    {
        $data = $request->validated();

        unset($data['photo']);

        $parentId          = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $data['parent_id'] = $parentId;
        $data['published'] = $request->boolean('published');
        $data['order']     = $this->chart->appendPosition($parentId);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->storePhoto($request->file('photo'));
        }

        // `path` and `depth` are completed by the model once the row exists.
        $unit = OrgUnit::create($data);

        return \redirect()
            ->route('admin.org-units.index')
            ->with('status', "Unidad «{$unit->name}» creada correctamente.");
    }

    /**
     * Edit form.
     */
    public function edit(OrgUnit $orgUnit): View
    {
        return \view('admin.org-units.edit', [
            'unit'    => $orgUnit,
            'parents' => $this->parentOptions($orgUnit),
        ]);
    }

    /**
     * Update a unit, moving the branch first when the parent changed.
     */
    public function update(UpdateOrgUnitRequest $request, OrgUnit $orgUnit): RedirectResponse
    {
        $data = $request->validated();

        unset($data['photo']);

        $parentWasSubmitted = \array_key_exists('parent_id', $data);
        $newParentId        = $parentWasSubmitted && $data['parent_id'] !== null
            ? (int) $data['parent_id']
            : null;

        unset($data['parent_id']);

        $data['published'] = $request->boolean('published');

        $currentParentId = $orgUnit->parent_id !== null ? (int) $orgUnit->parent_id : null;

        if ($parentWasSubmitted && $newParentId !== $currentParentId) {
            try {
                $this->chart->move($orgUnit, $newParentId);
            } catch (\InvalidArgumentException $e) {
                throw $this->invalidResponse('parent_id', $e->getMessage());
            }
        }

        // Upload last: a rejected move never leaves an orphan file behind.
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->storePhoto($request->file('photo'));
        }

        $orgUnit->update($data);

        return \redirect()
            ->route('admin.org-units.index')
            ->with('status', "Unidad «{$orgUnit->name}» actualizada correctamente.");
    }

    /**
     * Soft delete a unit (history and audit trail stay recoverable).
     *
     * Children are promoted to the deleted unit's parent first: the tree never
     * loses a branch to a deletion.
     */
    public function destroy(OrgUnit $orgUnit): RedirectResponse
    {
        $name = $orgUnit->name;

        foreach ($orgUnit->children()->get() as $child) {
            $this->chart->move($child, $orgUnit->parent_id);
        }

        $orgUnit->delete();

        return \redirect()
            ->route('admin.org-units.index')
            ->with('status', "Unidad «{$name}» eliminada correctamente.");
    }

    /**
     * Persist a new sibling order (drag & drop).
     */
    public function reorder(ReorderOrgUnitsRequest $request): JsonResponse|RedirectResponse
    {
        $parentId = $request->input('parent_id');
        $parentId = \is_numeric($parentId) ? (int) $parentId : null;

        /** @var array<int, int> $ids */
        $ids = \array_map(static fn (mixed $id): int => (int) $id, (array) $request->input('ids', []));

        try {
            $this->chart->reorder($parentId, $ids);
        } catch (\InvalidArgumentException $e) {
            throw $this->invalidResponse('ids', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return \response()->json([
                'message' => 'Orden actualizado.',
                'count'   => \count($ids),
                'order'   => \array_map(
                    static fn (int $id, int $position): array => ['id' => $id, 'position' => $position],
                    $ids,
                    \array_keys($ids),
                ),
            ]);
        }

        return \redirect()
            ->route('admin.org-units.index')
            ->with('status', 'Orden de las dependencias actualizado.');
    }

    /**
     * Move one unit (and its subtree) under a new parent.
     */
    public function move(MoveOrgUnitRequest $request): JsonResponse|RedirectResponse
    {
        $unitId   = (int) $request->input('id');
        $parent   = $request->input('parent_id');
        $parentId = \is_numeric($parent) ? (int) $parent : null;
        $position = $request->input('position');
        $position = \is_numeric($position) ? (int) $position : null;

        $unit = OrgUnit::query()->whereKey($unitId)->firstOrFail();

        try {
            $this->chart->move($unit, $parentId, $position);
        } catch (\InvalidArgumentException $e) {
            if (! $request->expectsJson()) {
                // Keyboard/arrow submit from the listing (S9): nothing changed,
                // the message explains why and the selection survives.
                return \redirect()
                    ->route('admin.org-units.index', $this->selectionQuery($request))
                    ->with('error', $e->getMessage());
            }

            throw $this->invalidResponse('parent_id', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return \response()->json([
                'message'   => 'Unidad reubicada.',
                'id'        => (int) $unit->getKey(),
                'parent_id' => $parentId,
                'path'      => (string) $unit->refresh()->path,
            ]);
        }

        return \redirect()
            ->route('admin.org-units.index', $this->selectionQuery($request))
            ->with('status', "Unidad «{$unit->name}» reubicada correctamente.");
    }

    /**
     * Query string that keeps the selected unit on the listing (S5).
     *
     * @return array<string, int>
     */
    private function selectionQuery(Request $request): array
    {
        $selection = $request->input('unidad');

        return \is_numeric($selection) ? ['unidad' => (int) $selection] : [];
    }

    /**
     * Process the optional portrait through the hardened image pipeline.
     */
    private function storePhoto(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw $this->invalidResponse('photo', 'Debe seleccionar una fotografía válida.');
        }

        try {
            return $this->uploads->upload($file, 'public', 'org-units');
        } catch (\InvalidArgumentException $e) {
            throw $this->invalidResponse('photo', $e->getMessage());
        }
    }

    /**
     * 422 answer carrying a single field error (HTMX/admin contract).
     */
    private function invalidResponse(string $field, string $message): HttpResponseException
    {
        return new HttpResponseException(
            \response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors'  => [$field => [$message]],
            ], 422),
        );
    }

    /**
     * Parent choices, indented by depth.
     *
     * When editing, the unit itself and its descendants are excluded: those
     * choices would create a cycle.
     *
     * @return array<int, string>
     */
    private function parentOptions(?OrgUnit $unit = null): array
    {
        $options = [];

        $units = OrgUnit::query()
            ->orderBy('depth')
            ->orderBy('order')
            ->orderBy('id')
            ->get(['id', 'name', 'depth', 'path']);

        foreach ($units as $candidate) {
            if ($unit instanceof OrgUnit && $this->isInsideBranch($candidate, $unit)) {
                continue;
            }

            $options[(int) $candidate->getKey()] = \str_repeat('· ', \max(0, (int) $candidate->depth)) . $candidate->name;
        }

        return $options;
    }

    /**
     * Trimmed, length-bounded search term (S10).
     */
    private function searchTerm(Request $request): string
    {
        $search = $request->query('search');

        return \is_string($search) ? \mb_substr(\trim($search), 0, 120) : '';
    }

    /**
     * Ancestors of one tree node, nearest first.
     *
     * Walks `parent_id` inside the already loaded tree instead of querying per
     * unit. A dangling parent id (a parent that no longer exists) is reported
     * as missing: the public chart hides that branch too, because the ancestor
     * is not among the published units.
     *
     * @param array<int, array<string, mixed>> $flat
     *
     * @return array{list: array<int, array<string, mixed>>, missing: bool}
     */
    private function ancestorChain(int $id, array $flat): array
    {
        $chain   = [];
        $missing = false;
        $cursor  = $flat[$id];
        $guard   = 0;

        while ($guard < 1000) {
            $guard++;

            $parentId = isset($cursor['parent_id']) && \is_numeric($cursor['parent_id'])
                ? (int) $cursor['parent_id']
                : null;

            if ($parentId === null) {
                break;
            }

            $parent = $flat[$parentId] ?? null;

            if (! \is_array($parent)) {
                $missing = true;

                break;
            }

            $chain[] = $parent;
            $cursor  = $parent;
        }

        return ['list' => $chain, 'missing' => $missing];
    }

    /**
     * Write the 1-based position and the level size into every node.
     *
     * Both are computed from the complete level, so the arrows (S9) and the
     * `Posición` line of the card (S6) stay correct while a filter hides some
     * of the siblings.
     *
     * @param array<int, array<string, mixed>> $nodes
     *
     * @return array<int, array<string, mixed>>
     */
    private function decorateBranch(array $nodes): array
    {
        $nodes     = \array_values($nodes);
        $total     = \count($nodes);
        $decorated = [];

        foreach ($nodes as $index => $node) {
            $children         = $node['children'] ?? [];
            $node['position'] = $index + 1;
            $node['siblings'] = $total;
            $node['children'] = \is_array($children) ? $this->decorateBranch($children) : [];
            $decorated[]      = $node;
        }

        return $decorated;
    }

    /**
     * Flatten a branch into an id-indexed map (children key dropped).
     *
     * @param array<int, array<string, mixed>> $nodes
     * @param array<int, array<string, mixed>> $flat
     */
    private function flattenBranch(array $nodes, array &$flat): void
    {
        foreach ($nodes as $node) {
            $children = $node['children'] ?? [];
            $id       = (int) ($node['id'] ?? 0);

            unset($node['children']);

            $flat[$id] = $node;

            if (\is_array($children) && $children !== []) {
                $this->flattenBranch($children, $flat);
            }
        }
    }

    /**
     * Keep the matching units and the ancestors that explain the hierarchy (S10).
     *
     * @param array<int, array<string, mixed>> $nodes
     * @param array<int, bool>                 $matches
     *
     * @return array<int, array<string, mixed>>
     */
    private function pruneBranch(array $nodes, array $matches): array
    {
        $kept = [];

        foreach ($nodes as $node) {
            $children = $node['children'] ?? [];
            $children = \is_array($children) ? $this->pruneBranch($children, $matches) : [];

            if (! isset($matches[(int) ($node['id'] ?? 0)]) && $children === []) {
                continue;
            }

            $node['children'] = $children;
            $kept[]           = $node;
        }

        return $kept;
    }

    /**
     * Whether the node matches the `estado` filter.
     *
     * `publicadas` means published *and* visible in the portal: the units whose
     * branch is unpublished have their own option (`ocultas`).
     *
     * @param array<string, mixed> $node
     */
    private function matchesEstado(array $node, string $estado, bool $hidden): bool
    {
        $published = (bool) ($node['published'] ?? false);

        return match ($estado) {
            'publicadas' => $published && ! $hidden,
            'borrador'   => ! $published,
            'ocultas'    => $published && $hidden,
            default      => true,
        };
    }

    /**
     * Whether the node matches the free-text search.
     *
     * @param array<string, mixed> $node
     */
    private function matchesSearch(array $node, string $search): bool
    {
        foreach (['name', 'head_title', 'head_name', 'email'] as $field) {
            $value = $node[$field] ?? null;

            if (\is_string($value) && $value !== '' && \mb_stripos($value, $search) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sidebar card data for the selected unit (S6, S7).
     *
     * @param array<int, array<string, mixed>>      $flat
     * @param array<int, array<int, int>>           $byParent
     * @param array<int, bool>                      $branchHidden
     * @param array<int, array<string, mixed>|null> $draftAncestor
     *
     * @return array<string, mixed>|null
     */
    private function fichaData(
        int $id,
        array $flat,
        array $byParent,
        array $branchHidden,
        array $draftAncestor,
    ): ?array {
        $node = $flat[$id] ?? null;

        if (! \is_array($node)) {
            return null;
        }

        $childIds          = $byParent[$id] ?? [];
        $publishedChildren = 0;

        foreach ($childIds as $childId) {
            if ((bool) ($flat[$childId]['published'] ?? false)) {
                $publishedChildren++;
            }
        }

        $published = (bool) ($node['published'] ?? false);
        $hidden    = $published && $branchHidden[$id];
        $draft     = $draftAncestor[$id] ?? null;
        $unit      = OrgUnit::query()->whereKey($id)->first();
        $phone     = $this->textOrNull($node['phone'] ?? null);

        return [
            'id'                 => $id,
            'name'               => (string) ($node['name'] ?? ''),
            'published'          => $published,
            'hidden'             => $hidden,
            'head_title'         => $this->textOrNull($node['head_title'] ?? null),
            'head_name'          => $this->textOrNull($node['head_name'] ?? null),
            'email'              => $this->textOrNull($node['email'] ?? null),
            'phone'              => $phone,
            'phone_href'         => $phone !== null ? (string) \preg_replace('/[^0-9+]/', '', $phone) : null,
            'position'           => (int) ($node['position'] ?? 1),
            'siblings'           => (int) ($node['siblings'] ?? 1),
            'order'              => (int) ($node['order'] ?? 0),
            'children'           => \count($childIds),
            'children_published' => $publishedChildren,
            'parent_id'          => $unit?->parent_id,
            'public_url'         => $published && ! $hidden
                ? \route('organigrama.public') . '#org-unit-' . $id
                : null,
            'draft_ancestor' => \is_array($draft)
                ? ['id' => (int) ($draft['id'] ?? 0), 'name' => (string) ($draft['name'] ?? '')]
                : null,
            'parents'      => $unit instanceof OrgUnit ? $this->parentOptions($unit) : [],
            'max_position' => \max(0, (int) ($node['siblings'] ?? 1) - 1),
        ];
    }

    /**
     * Trimmed string value, or null when the column is empty.
     */
    private function textOrNull(mixed $value): ?string
    {
        if (! \is_string($value)) {
            return null;
        }

        $value = \trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * Whether the candidate is the unit itself or one of its descendants.
     */
    private function isInsideBranch(OrgUnit $candidate, OrgUnit $unit): bool
    {
        if ((int) $candidate->getKey() === (int) $unit->getKey()) {
            return true;
        }

        $path = (string) $candidate->path;

        return $path !== '' && \str_starts_with($path, (string) $unit->path . '.');
    }
}
