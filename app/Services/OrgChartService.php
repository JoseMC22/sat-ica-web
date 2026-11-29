<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OrgUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Organizational chart hierarchy (S9).
 *
 * The tree has exactly one source of truth (`parent_id`) and two derived
 * columns that make the read paths cheap:
 *
 *  * `path`  — materialized path built from ancestor ids (`1.4.7`).
 *  * `depth` — 0 for roots, parent depth + 1 otherwise.
 *
 * Both are rebuilt here, never computed in the views, and the public tree uses
 * the path to hide a whole branch when one of its ancestors is unpublished.
 *
 * Every mutation runs inside a transaction: the reorder assertion is evaluated
 * with the children locked, so a concurrent move cannot smuggle a unit that is
 * not a child of the requested parent into the new order.
 */
final class OrgChartService
{
    /**
     * Persist a new sibling order for the children of one parent.
     *
     * The payload is untrusted: `$orderedIds` must be exactly the set of units
     * that currently depend on `$parentId`. Anything else (an id from another
     * branch, a duplicate, a missing sibling) is rejected before a single row
     * is touched, which is what makes the endpoint safe against "hijacking" a
     * unit into a parent it does not belong to.
     *
     * @param array<int, int|string> $orderedIds
     *
     * @throws \InvalidArgumentException when the ids are not the current children
     */
    public function reorder(?int $parentId, array $orderedIds): void
    {
        $ids = $this->normalizeIds($orderedIds);

        DB::transaction(function () use ($parentId, $ids): void {
            $children = $this->childrenOf($parentId)->keyBy(static fn (OrgUnit $unit): int => (int) $unit->getKey());

            $this->assertSameChildren($children, $ids);

            $ordered = [];

            foreach ($ids as $id) {
                /** @var OrgUnit $child */
                $child     = $children->get($id);
                $ordered[] = $child;
            }

            $this->persistOrder(new Collection($ordered));
        });
    }

    /**
     * Move a unit (and its whole subtree) under a new parent and position.
     *
     * Guards (S9):
     *  * a unit can never become its own parent;
     *  * a unit can never be moved under one of its own descendants (cycle),
     *    which is detected with the materialized path prefix.
     *
     * On success the moved unit keeps its identity, its descendants keep their
     * relative shape (path prefix replaced, depth shifted) and both the source
     * and destination sibling lists are renumbered from zero.
     *
     * @throws \InvalidArgumentException on an invalid parent, a cycle or a missing unit
     */
    public function move(OrgUnit|int $unit, ?int $newParentId, ?int $position = null): OrgUnit
    {
        $unit      = $this->resolveUnit($unit);
        $newParent = $newParentId !== null ? OrgUnit::query()->whereKey($newParentId)->first() : null;

        if ($newParentId !== null && ! $newParent instanceof OrgUnit) {
            throw new \InvalidArgumentException('La unidad padre seleccionada no existe.');
        }

        if ($newParent instanceof OrgUnit && $this->isSelfOrDescendant($unit, $newParent)) {
            throw new \InvalidArgumentException('No se puede mover una unidad bajo una de sus propias dependencias.');
        }

        $unit = DB::transaction(function () use ($unit, $newParent, $position): OrgUnit {
            /** @var OrgUnit $locked */
            $locked      = OrgUnit::query()->whereKey($unit->getKey())->lockForUpdate()->firstOrFail();
            $oldParentId = $locked->parent_id;
            $oldPath     = \is_string($locked->path) ? $locked->path : '';
            $oldDepth    = (int) $locked->depth;
            $newPath     = $newParent instanceof OrgUnit
                ? (string) $newParent->path . '.' . $locked->getKey()
                : (string) $locked->getKey();
            $newDepth = $newParent instanceof OrgUnit ? (int) $newParent->depth + 1 : 0;

            if ($oldPath !== '' && $oldPath !== $newPath) {
                $this->rebuildSubtreePaths($locked, $oldPath, $newPath, $newDepth - $oldDepth);
            }

            $locked->update([
                'parent_id' => $newParent instanceof OrgUnit ? $newParent->getKey() : null,
                'path'      => $newPath,
                'depth'     => $newDepth,
            ]);

            if ($oldParentId !== ($newParent instanceof OrgUnit ? $newParent->getKey() : null)) {
                $this->reindexSiblings($oldParentId, (int) $locked->getKey());
            }

            $this->placeSibling($newParent instanceof OrgUnit ? $newParent->getKey() : null, $locked, $position);

            return $locked;
        });

        return $unit->refresh();
    }

    /**
     * Position a new unit at the end of its parent's children.
     */
    public function appendPosition(?int $parentId): int
    {
        return $this->childrenOf($parentId)->count();
    }

    /**
     * Public tree: published units whose ancestors are all published.
     *
     * A unit whose ancestor is unpublished never reaches the public tree, and
     * neither do its descendants (they are attached to a node that is never
     * emitted). Each node carries its `path` and `depth` so a template can
     * index or label a level without extra queries.
     *
     * @return array<int, array<string, mixed>>
     */
    public function tree(): array
    {
        $units = OrgUnit::query()
            ->published()
            ->orderBy('depth')
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        $publishedIds = $units
            ->map(static fn (OrgUnit $unit): int => (int) $unit->getKey())
            ->all();

        $visible = $units
            ->filter(static fn (OrgUnit $unit): bool => \array_diff($unit->ancestorIds(), $publishedIds) === [])
            ->values();

        return $this->buildBranch($this->groupByParent($visible), 0);
    }

    /**
     * Admin tree: every unit, including unpublished drafts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function adminTree(): array
    {
        $units = OrgUnit::query()
            ->orderBy('depth')
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        return $this->buildBranch($this->groupByParent($units), 0);
    }

    /**
     * Children of one parent, locked and in current display order.
     *
     * @return Collection<int, OrgUnit>
     */
    private function childrenOf(?int $parentId): Collection
    {
        return OrgUnit::query()
            ->where('parent_id', $parentId)
            ->orderBy('order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * Reject ids that are not exactly the current children of the parent.
     *
     * @param Collection<int, OrgUnit> $children
     * @param array<int, int>          $ids
     *
     * @throws \InvalidArgumentException
     */
    private function assertSameChildren(Collection $children, array $ids): void
    {
        $current = $children
            ->map(static fn (OrgUnit $unit): int => (int) $unit->getKey())
            ->sort()
            ->values()
            ->all();

        $requested = $ids;
        \sort($requested);

        if ($current !== $requested || \count($current) !== \count($ids)) {
            throw new \InvalidArgumentException('El orden enviado solo puede contener las dependencias directas del padre indicado.');
        }
    }

    /**
     * Normalize an untrusted id list: integers only, no duplicates.
     *
     * @param array<int|string, int|string> $ids
     *
     * @return array<int, int>
     */
    private function normalizeIds(array $ids): array
    {
        $normalized = [];

        foreach ($ids as $id) {
            $value = \filter_var($id, FILTER_VALIDATE_INT);

            if ($value === false || $value < 1) {
                throw new \InvalidArgumentException('El orden enviado contiene identificadores no válidos.');
            }

            $normalized[] = $value;
        }

        if (\count(\array_unique($normalized)) !== \count($normalized)) {
            throw new \InvalidArgumentException('El orden enviado contiene unidades repetidas.');
        }

        return $normalized;
    }

    /**
     * Release the given model or resolve it from its id.
     */
    private function resolveUnit(OrgUnit|int $unit): OrgUnit
    {
        if ($unit instanceof OrgUnit) {
            return $unit;
        }

        $resolved = OrgUnit::query()->whereKey($unit)->first();

        if (! $resolved instanceof OrgUnit) {
            throw new \InvalidArgumentException('La unidad organizacional no existe.');
        }

        return $resolved;
    }

    /**
     * Cycle guard: is `$candidate` the unit itself or one of its descendants?
     *
     * The materialized path answers it in constant time: a descendant path
     * starts with `<unit path>.`. When a path is missing, the parent chain is
     * walked instead so legacy rows cannot slip through.
     */
    private function isSelfOrDescendant(OrgUnit $unit, OrgUnit $candidate): bool
    {
        if ($candidate->getKey() === $unit->getKey()) {
            return true;
        }

        $unitPath      = \is_string($unit->path) ? $unit->path : '';
        $candidatePath = \is_string($candidate->path) ? $candidate->path : '';

        if ($unitPath !== '' && $candidatePath !== '') {
            return $candidatePath === $unitPath || \str_starts_with($candidatePath, $unitPath . '.');
        }

        $cursor = $candidate;
        $guard  = 0;

        while ($cursor instanceof OrgUnit && $guard < 1000) {
            if ($cursor->getKey() === $unit->getKey()) {
                return true;
            }

            $cursor = $cursor->parent_id !== null
                ? OrgUnit::query()->whereKey($cursor->parent_id)->first()
                : null;

            $guard++;
        }

        return false;
    }

    /**
     * Shift each descendant path/depth by replacing the old prefix.
     */
    private function rebuildSubtreePaths(OrgUnit $unit, string $oldPath, string $newPath, int $depthShift): void
    {
        $descendants = OrgUnit::query()
            ->where('path', 'like', $oldPath . '.%')
            ->whereKeyNot($unit->getKey())
            ->get();

        foreach ($descendants as $descendant) {
            $descendant->update([
                'path'  => $newPath . \substr((string) $descendant->path, \strlen($oldPath)),
                'depth' => $descendant->depth + $depthShift,
            ]);
        }
    }

    /**
     * Renumber the remaining children of the source parent from zero.
     */
    private function reindexSiblings(?int $parentId, int $excludeId): void
    {
        $siblings = $this->childrenOf($parentId)
            ->reject(static fn (OrgUnit $unit): bool => (int) $unit->getKey() === $excludeId)
            ->values();

        $this->persistOrder($siblings);
    }

    /**
     * Insert the moved unit at the requested position of its new parent.
     */
    private function placeSibling(?int $parentId, OrgUnit $unit, ?int $position): void
    {
        $siblings = $this->childrenOf($parentId)
            ->reject(static fn (OrgUnit $candidate): bool => (int) $candidate->getKey() === (int) $unit->getKey())
            ->values()
            ->all();

        $index = $position ?? \count($siblings);
        $index = \max(0, \min($index, \count($siblings)));

        \array_splice($siblings, $index, 0, [$unit]);

        $this->persistOrder(new Collection($siblings));
    }

    /**
     * Write the given position for each unit, skipping unchanged rows.
     *
     * Model updates (not a bulk query) keep the audit trail complete: every
     * reorder leaves an `updated` entry per touched unit (S2).
     *
     * @param Collection<int, OrgUnit> $units
     */
    private function persistOrder(Collection $units): void
    {
        foreach ($units->values() as $index => $unit) {
            if ((int) $unit->order !== $index) {
                $unit->update(['order' => $index]);
            }
        }
    }

    /**
     * Group units by parent id, with `0` standing in for roots.
     *
     * @param Collection<int, OrgUnit> $units
     *
     * @return array<int, array<int, OrgUnit>>
     */
    private function groupByParent(Collection $units): array
    {
        $grouped = [];

        foreach ($units as $unit) {
            $grouped[(int) ($unit->parent_id ?? 0)][] = $unit;
        }

        return $grouped;
    }

    /**
     * Recursively render the grouped units as nested arrays.
     *
     * @param array<int, array<int, OrgUnit>> $grouped
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildBranch(array $grouped, int $parentId): array
    {
        $branch = [];

        foreach ($grouped[$parentId] ?? [] as $unit) {
            $branch[] = [
                'id'           => (int) $unit->getKey(),
                'parent_id'    => $unit->parent_id,
                'name'         => (string) $unit->name,
                'qualified_id' => $unit->qualified_id,
                'head_title'   => $unit->head_title,
                'head_name'    => $unit->head_name,
                'photo_url'    => $unit->photoUrl(),
                'email'        => $unit->email,
                'phone'        => $unit->phone,
                'path'         => (string) $unit->path,
                'depth'        => (int) $unit->depth,
                'order'        => (int) $unit->order,
                'published'    => (bool) $unit->published,
                'children'     => $this->buildBranch($grouped, (int) $unit->getKey()),
            ];
        }

        return $branch;
    }
}
