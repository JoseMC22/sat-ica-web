<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\OrgUnit;
use App\Services\OrgChartService;
use Tests\TestCase;

/**
 * Organizational chart hierarchy (S9).
 *
 * The service owns the two invariants of the module: a reorder can only touch
 * the children of the declared parent, and a branch can never be moved under
 * its own descendant. The materialized path/depth columns are derived state:
 * these tests assert they are rebuilt for the whole subtree, not just the row.
 *
 * @internal
 *
 * @small
 */
class OrgChartServiceTest extends TestCase
{
    public function testReorderPersistsOnlyTheCurrentChildrenOfTheParent(): void
    {
        $root = OrgUnit::factory()->published()->create();

        $first  = OrgUnit::factory()->published()->childOf($root, 0)->create();
        $second = OrgUnit::factory()->published()->childOf($root, 1)->create();
        $third  = OrgUnit::factory()->published()->childOf($root, 2)->create();

        $outsider = OrgUnit::factory()->published()->create();

        $service = \app(OrgChartService::class);

        $service->reorder($root->id, [$third->id, $second->id, $first->id]);

        $this->assertSame(0, $third->fresh()->order);
        $this->assertSame(1, $second->fresh()->order);
        $this->assertSame(2, $first->fresh()->order);

        // Hijack: a unit from another branch can never be injected, not even
        // when it is sent alongside a valid subset.
        try {
            $service->reorder($root->id, [$outsider->id, $third->id, $second->id, $first->id]);
            $this->fail('Reordering with a foreign unit must be rejected.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('dependencias directas', $e->getMessage());
        }

        $this->assertSame(0, $third->fresh()->order);
        $this->assertSame(1, $second->fresh()->order);
        $this->assertSame(2, $first->fresh()->order);
        $this->assertNull($outsider->fresh()->parent_id);
    }

    public function testMoveRejectsMovingAUnitUnderItsOwnDescendant(): void
    {
        $root       = OrgUnit::factory()->published()->create();
        $child      = OrgUnit::factory()->published()->childOf($root)->create();
        $grandchild = OrgUnit::factory()->published()->childOf($child)->create();

        $before = [
            'root'       => [$root->path, $root->depth, $root->parent_id],
            'child'      => [$child->path, $child->depth, $child->parent_id],
            'grandchild' => [$grandchild->path, $grandchild->depth, $grandchild->parent_id],
        ];

        try {
            \app(OrgChartService::class)->move($root, $grandchild->id);
            $this->fail('A cycle must be rejected.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('dependencias', $e->getMessage());
        }

        $this->assertSame($before['root'], [$root->fresh()->path, $root->fresh()->depth, $root->fresh()->parent_id]);
        $this->assertSame($before['child'], [$child->fresh()->path, $child->fresh()->depth, $child->fresh()->parent_id]);
        $this->assertSame($before['grandchild'], [$grandchild->fresh()->path, $grandchild->fresh()->depth, $grandchild->fresh()->parent_id]);
    }

    public function testMoveRebuildsPathAndDepthForTheWholeSubtree(): void
    {
        $origin      = OrgUnit::factory()->published()->create();
        $destination = OrgUnit::factory()->published()->create();

        $siblingAtDestination = OrgUnit::factory()->published()->childOf($destination, 0)->create();

        $branch     = OrgUnit::factory()->published()->childOf($origin, 0)->create();
        $grandchild = OrgUnit::factory()->published()->childOf($branch, 0)->create();

        \app(OrgChartService::class)->move($branch, $destination->id, 0);

        $moved = $branch->fresh();

        $this->assertSame($destination->id, $moved->parent_id);
        $this->assertSame($destination->path . '.' . $branch->id, $moved->path);
        $this->assertSame(1, $moved->depth);
        $this->assertSame(0, $moved->order);
        $this->assertSame(1, $siblingAtDestination->fresh()->order);

        $movedGrandchild = $grandchild->fresh();

        $this->assertSame($moved->path . '.' . $grandchild->id, $movedGrandchild->path);
        $this->assertSame(2, $movedGrandchild->depth);
        $this->assertSame([$destination->id, $branch->id], $movedGrandchild->ancestorIds());
    }

    public function testPublicTreeHidesAnUnpublishedAncestorAndItsDescendants(): void
    {
        $root      = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);
        $visible   = OrgUnit::factory()->published()->childOf($root)->create(['name' => 'Administración']);
        $published = OrgUnit::factory()->published()->childOf($visible)->create(['name' => 'Recaudación']);

        $hiddenBranch = OrgUnit::factory()->childOf($root)->create(['name' => 'Unidad en borrador']);
        OrgUnit::factory()->published()->childOf($hiddenBranch)->create(['name' => 'Dependencia en borrador']);

        $hiddenRoot = OrgUnit::factory()->create(['name' => 'Raíz sin publicar']);
        OrgUnit::factory()->published()->childOf($hiddenRoot)->create(['name' => 'Hija de raíz sin publicar']);

        $tree = \app(OrgChartService::class)->tree();

        $this->assertCount(1, $tree);
        $this->assertSame('Superintendencia', $tree[0]['name']);
        $this->assertSame('Administración', $tree[0]['children'][0]['name']);
        $this->assertSame('Recaudación', $tree[0]['children'][0]['children'][0]['name']);

        $names = $this->flattenNames($tree);

        $this->assertContains('Recaudación', $names);
        $this->assertNotContains('Unidad en borrador', $names);
        $this->assertNotContains('Dependencia en borrador', $names);
        $this->assertNotContains('Raíz sin publicar', $names);
        $this->assertNotContains('Hija de raíz sin publicar', $names);

        // The admin tree still knows about every unit (nothing was deleted).
        $this->assertCount(7, $this->flattenNames(\app(OrgChartService::class)->adminTree()));
        $this->assertSame($root->path . '.' . $visible->id . '.' . $published->id, $published->path);
    }

    /**
     * Flatten every name of a nested tree.
     *
     * @param array<int, array<string, mixed>> $tree
     *
     * @return array<int, string>
     */
    private function flattenNames(array $tree): array
    {
        $names = [];

        foreach ($tree as $node) {
            $names[] = (string) $node['name'];

            /** @var array<int, array<string, mixed>> $children */
            $children = $node['children'];

            foreach ($this->flattenNames($children) as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
