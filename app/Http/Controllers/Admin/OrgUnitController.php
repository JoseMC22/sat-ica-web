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
    public function __construct(
        private readonly OrgChartService $chart,
        private readonly SecureFileUpload $uploads,
    ) {}

    /**
     * Hierarchical listing (all units, published or not).
     */
    public function index(): View
    {
        return \view('admin.org-units.index', [
            'tree'    => $this->chart->adminTree(),
            'parents' => $this->parentOptions(),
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
            ->route('admin.org-units.index')
            ->with('status', "Unidad «{$unit->name}» reubicada correctamente.");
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
