<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Organizational chart admin + public surface (S9 / S3).
 *
 * @internal
 *
 * @small
 */
class OrgUnitTest extends TestCase
{
    public function testAdminOrganigramIsReachableForEditor(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $root  = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);
        $child = OrgUnit::factory()->published()->childOf($root)->create(['name' => 'Administración']);

        $this->actingAs($editor)
            ->get('/admin/org-units')
            ->assertOk()
            ->assertSee('Organigrama')
            ->assertSee('Superintendencia')
            ->assertSee('Administración')
            // The drag & drop hooks only exist on this listing.
            ->assertSee('data-sortable-org', false)
            ->assertSee('data-org-parent-id="' . $root->id . '"', false)
            ->assertSee(\route('admin.org-units.reorder'), false);

        $this->actingAs($editor)
            ->get('/admin/org-units/create')
            ->assertOk()
            ->assertSee('Nueva unidad orgánica');

        $this->actingAs($editor)
            ->get('/admin/org-units/' . $child->id . '/edit')
            ->assertOk()
            ->assertSee('Administración');
    }

    public function testEditorCanCreateUnitWithPhoto(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $root = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);

        $response = $this->actingAs($editor)->post('/admin/org-units', [
            'parent_id'    => $root->id,
            'name'         => 'Gerencia de Administración Tributaria',
            'qualified_id' => 'GAT',
            'head_title'   => 'Gerente de Administración Tributaria',
            'head_name'    => 'Ana Quispe Ramos',
            'email'        => 'tributos@sat-ica.gob.pe',
            'phone'        => '+51 (056) 234-567',
            'published'    => '1',
            'photo'        => UploadedFile::fake()->image('responsable.jpg', 480, 480),
        ]);

        $response->assertRedirect('/admin/org-units');

        $unit = OrgUnit::query()->where('name', 'Gerencia de Administración Tributaria')->first();

        $this->assertInstanceOf(OrgUnit::class, $unit);
        $this->assertSame($root->id, $unit->parent_id);
        $this->assertSame($root->path . '.' . $unit->id, $unit->path);
        $this->assertSame(1, $unit->depth);
        $this->assertSame(0, $unit->order);
        $this->assertTrue($unit->published);
        $this->assertSame('tributos@sat-ica.gob.pe', $unit->email);
        $this->assertSame('+51 (056) 234-567', $unit->phone);
        $this->assertIsString($unit->photo_path);
        $this->assertStringEndsWith('.webp', $unit->photo_path);
        Storage::disk('public')->assertExists($unit->photo_path);

        // Every write lands in the immutable audit trail (S2).
        $this->assertDatabaseHas('audits', [
            'auditable_type' => OrgUnit::class,
            'auditable_id'   => $unit->id,
            'event'          => 'created',
        ]);
    }

    public function testPublicChartShowsOnlyPublishedUnitsAndHidesUnpublishedBranches(): void
    {
        $root = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);
        $area = OrgUnit::factory()->published()->childOf($root)->create([
            'name'       => 'Administración Tributaria',
            'head_title' => 'Gerente de Administración Tributaria',
            'head_name'  => 'Ana Quispe Ramos',
            'email'      => 'tributos@sat-ica.gob.pe',
            'phone'      => '+51 056 234567',
        ]);
        OrgUnit::factory()->published()->childOf($area)->create(['name' => 'Recaudación']);

        $draft = OrgUnit::factory()->childOf($root)->create(['name' => 'Unidad en borrador']);
        OrgUnit::factory()->published()->childOf($draft)->create(['name' => 'Dependencia en borrador']);

        $response = $this->get('/organigrama');

        $response->assertOk();
        $response->assertSee('Superintendencia');
        $response->assertSee('Administración Tributaria');
        $response->assertSee('Gerente de Administración Tributaria');
        $response->assertSee('Ana Quispe Ramos');
        $response->assertSee('mailto:tributos@sat-ica.gob.pe', false);
        $response->assertSee('href="tel:+51056234567"', false);

        // Artboard 04 draws the full tree: no progressive-disclosure fold.
        $response->assertDontSee('<details', false);
        $response->assertSee('ul class="children"', false);
        $response->assertSee('>Recaudación</b>', false);

        // Unpublished data never reaches the public document.
        $response->assertDontSee('Unidad en borrador');
        $response->assertDontSee('Dependencia en borrador');
    }

    public function testReorderEndpointPersistsOrderForEditorAndRejectsGuests(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $root = OrgUnit::factory()->published()->create();

        $first  = OrgUnit::factory()->published()->childOf($root, 0)->create();
        $second = OrgUnit::factory()->published()->childOf($root, 1)->create();
        $third  = OrgUnit::factory()->published()->childOf($root, 2)->create();

        $response = $this->actingAs($editor)->postJson('/admin/org-units/reorder', [
            'parent_id' => $root->id,
            'ids'       => [$third->id, $first->id, $second->id],
        ]);

        $response->assertOk();
        $response->assertJson(['message' => 'Orden actualizado.', 'count' => 3]);

        $this->assertSame(0, $third->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
        $this->assertSame(2, $second->fresh()->order);

        // A forged id (unit of another branch) is a validation error, and the
        // stored order does not change.
        $outsider = OrgUnit::factory()->published()->create();

        $this->actingAs($editor)->postJson('/admin/org-units/reorder', [
            'parent_id' => $root->id,
            'ids'       => [$outsider->id, $third->id, $first->id, $second->id],
        ])->assertStatus(422);

        $this->assertSame(0, $third->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
        $this->assertSame(2, $second->fresh()->order);

        // Guests never reach the endpoint.
        \auth()->logout();

        $this->postJson('/admin/org-units/reorder', [
            'parent_id' => $root->id,
            'ids'       => [$first->id, $second->id, $third->id],
        ])->assertStatus(401);

        $this->assertSame(0, $third->fresh()->order);

        // The move endpoint relocates a branch and rebuilds its path.
        $branch = OrgUnit::factory()->published()->childOf($first)->create();

        $this->actingAs($editor)->post('/admin/org-units/move', [
            'id'        => $branch->id,
            'parent_id' => $root->id,
            'position'  => 0,
        ])->assertRedirect('/admin/org-units');

        $moved = $branch->fresh();

        $this->assertSame($root->id, $moved->parent_id);
        $this->assertSame($root->path . '.' . $branch->id, $moved->path);
        $this->assertSame(0, $moved->order);
    }
}
