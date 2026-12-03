<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Admin organigrama screen (S2-S12 of odd/tasks/admin-orgchart.md).
 *
 * The screen implements design/sat-ica-admin-orgchart/01-arbol-y-ficha.html:
 * a hierarchy tree on the left and the selected unit's file card on the right.
 * Every assertion goes through the public interface (status code and rendered
 * HTML), never through internal storage, and the four tests of
 * tests/Feature/OrgUnitTest.php keep their own contract untouched.
 *
 * @internal
 *
 * @small
 */
class AdminOrgChartScreenTest extends TestCase
{
    // ---------------------------------------------------------------- S2 ----

    public function testHeaderShowsRealCountsAndBothPageActions(): void
    {
        $root = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);

        OrgUnit::factory()->published()->childOf($root, 0)->create(['name' => 'Administración']);
        OrgUnit::factory()->published()->childOf($root, 1)->create(['name' => 'Asesoría Legal']);

        $draft = OrgUnit::factory()->childOf($root, 2)->create(['name' => 'Oficina de Tecnología']);
        OrgUnit::factory()->published()->childOf($draft)->create(['name' => 'Soporte Técnico']);

        $response = $this->actingAs($this->editor())->get('/admin/org-units');

        $response->assertOk();
        $response->assertSee('<h1>Organigrama</h1>', false);

        $response->assertSeeText('5 unidades');
        $response->assertSeeText('4 publicadas');
        $response->assertSeeText('1 en borrador');
        $response->assertSeeText('1 publicada oculta');

        $response->assertSee(
            'href="' . \route('organigrama.public') . '" target="_blank" rel="noopener"',
            false,
        );
        $response->assertSeeText('Ver organigrama público ↗');
        $response->assertSee('href="' . \route('admin.org-units.create') . '"', false);
        $response->assertSeeText('Nueva unidad');
    }

    // ---------------------------------------------------------------- S3 ----

    public function testTreeRowsShowAvatarNameRoleBadgesAndLevelArrows(): void
    {
        $root = OrgUnit::factory()->published()->create([
            'name'       => 'Superintendencia',
            'head_title' => 'Superintendente',
            'head_name'  => 'María Quispe',
        ]);

        OrgUnit::factory()->published()->childOf($root, 0)->create(['name' => 'Asesoría Legal']);
        OrgUnit::factory()->childOf($root, 1)->create(['name' => 'Oficina de Tecnología']);

        $response = $this->actingAs($this->editor())->get('/admin/org-units');

        $response->assertOk();

        // Avatar de iniciales, nombre y "Cargo · Responsable" debajo.
        $response->assertSee('<span class="org-avatar" aria-hidden="true">SU</span>', false);
        $response->assertSee('<span class="org-avatar" aria-hidden="true">AL</span>', false);
        $response->assertSee('class="org-name"', false);
        $response->assertSeeText('Superintendente · María Quispe');

        // Badge de estado por unidad.
        $response->assertSeeText('Publicada');
        $response->assertSeeText('Borrador');

        // Enlaces de edición por fila.
        $response->assertSee('href="' . \route('admin.org-units.edit', $root->id) . '"', false);
        $response->assertSeeText('Editar Superintendencia');

        // Primera y última unidad del nivel con la flecha correspondiente deshabilitada.
        $response->assertSee('aria-label="Subir Superintendencia en su nivel" disabled', false);
        $response->assertSee('aria-label="Bajar Superintendencia en su nivel" disabled', false);
        $response->assertSee('aria-label="Subir Asesoría Legal en su nivel" disabled', false);
        $response->assertSee('aria-label="Bajar Oficina de Tecnología en su nivel" disabled', false);
        // Las flechas que sí pueden moverse no quedan deshabilitadas.
        $response->assertDontSee('aria-label="Bajar Asesoría Legal en su nivel" disabled', false);
        $response->assertDontSee('aria-label="Subir Oficina de Tecnología en su nivel" disabled', false);

        // La jerarquía se ve por indentación con riel a la izquierda.
        $response->assertSee('<ul class="org-tree org-children"', false);
        $response->assertSee('aria-labelledby="org-unit-label-' . $root->id . '"', false);
    }

    // ---------------------------------------------------------------- S4 ----

    public function testTreeKeepsTheDragAndDropContract(): void
    {
        $root  = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);
        $child = OrgUnit::factory()->published()->childOf($root)->create(['name' => 'Administración']);

        $response = $this->actingAs($this->editor())->get('/admin/org-units');

        $response->assertOk();

        $response->assertSee('data-sortable-org', false);
        $response->assertSee(
            'data-org-reorder-url="' . \route('admin.org-units.reorder') . '"',
            false,
        );
        $response->assertSee('data-org-parent-id="' . $root->id . '"', false);
        $response->assertSee('data-org-parent-id=""', false);
        $response->assertSee('data-org-level="1"', false);
        $response->assertSee('data-org-level="2"', false);

        // li[data-org-id] > div (fila) con data-org-position y el asa de arrastre.
        $response->assertSee('<li data-org-id="' . $child->id . '">', false);
        $response->assertSee('data-org-position', false);
        $response->assertSee('data-org-drag-handle', false);
        $response->assertSee('<div class="org-row', false);
    }

    // ---------------------------------------------------------------- S5 ----

    public function testSelectionTravelsInTheUrlAndFallsBackToTheFirstRoot(): void
    {
        $root  = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);
        $child = OrgUnit::factory()->published()->childOf($root)->create(['name' => 'Administración']);

        $editor = $this->editor();

        $selected = $this->actingAs($editor)->get('/admin/org-units?unidad=' . $child->id);

        $selected->assertOk();
        $selected->assertSee('<div class="org-row is-selected"', false);
        $selected->assertSee('aria-current="true"', false);
        $selected->assertSee('<h2 id="ficha-titulo">Administración</h2>', false);

        // Solo una fila queda resaltada, y la selección se puede compartir.
        $this->assertSame(1, \substr_count((string) $selected->getContent(), 'aria-current="true"'));
        $selected->assertSee('href="' . \route('admin.org-units.index', ['unidad' => $root->id]) . '"', false);

        // Un id que no existe cae en la primera unidad raíz disponible.
        $fallback = $this->actingAs($editor)->get('/admin/org-units?unidad=999999');

        $fallback->assertOk();
        $fallback->assertSee('<h2 id="ficha-titulo">Superintendencia</h2>', false);
        $this->assertSame(1, \substr_count((string) $fallback->getContent(), 'aria-current="true"'));
    }

    // ---------------------------------------------------------------- S6 ----

    public function testSidebarCardShowsTheUnitFileAndItsMoveBlock(): void
    {
        $root = OrgUnit::factory()->published()->create([
            'name'       => 'Superintendencia',
            'head_title' => 'Superintendente',
            'head_name'  => 'María Quispe',
            'email'      => 'superintendencia@sat-ica.gob.pe',
            'phone'      => '+51 (056) 234-567',
        ]);

        $legal   = OrgUnit::factory()->published()->childOf($root, 0)->create(['name' => 'Asesoría Legal']);
        $recauda = OrgUnit::factory()->published()->childOf($root, 1)->create(['name' => 'Recaudación']);
        OrgUnit::factory()->childOf($root, 2)->create(['name' => 'Logística']);

        $editor = $this->editor();

        $rootResponse = $this->actingAs($editor)->get('/admin/org-units?unidad=' . $root->id);

        $rootResponse->assertOk();
        $rootResponse->assertSee('<h2 id="ficha-titulo">Superintendencia</h2>', false);
        $rootResponse->assertSeeText('1 de 1 en su nivel');
        $rootResponse->assertSeeText('3 unidades directas · 2 publicadas');
        $rootResponse->assertSee('/organigrama#org-unit-' . $root->id);

        // Cargo, responsable y canales de contacto reales.
        $rootResponse->assertSeeText('Superintendente');
        $rootResponse->assertSeeText('María Quispe');
        $rootResponse->assertSee('href="mailto:superintendencia@sat-ica.gob.pe"', false);
        $rootResponse->assertSee('href="tel:+51056234567"', false);

        $leafResponse = $this->actingAs($editor)->get('/admin/org-units?unidad=' . $legal->id);

        $leafResponse->assertOk();
        $leafResponse->assertSee('<h2 id="ficha-titulo">Asesoría Legal</h2>', false);

        // Posición entre hermanos y dependencias directas.
        $leafResponse->assertSeeText('1 de 3 en su nivel');
        $leafResponse->assertSeeText('0 unidades directas');

        // `Mover a`: la propia unidad y sus descendientes no se ofrecen.
        $parents = $this->selectMarkup($leafResponse, 'ficha-parent');

        $this->assertStringNotContainsString('value="' . $legal->id . '"', $parents);
        $this->assertStringContainsString('value="' . $root->id . '"', $parents);
        $this->assertStringContainsString('value="' . $recauda->id . '"', $parents);

        // La posición está acotada por el número de hermanos del nivel.
        $leafResponse->assertSee('<input id="ficha-position" name="position" type="number" min="0" max="2" value="0">', false);

        // Acciones y zona de riesgo.
        $leafResponse->assertSee('href="' . \route('admin.org-units.edit', $legal->id) . '"', false);
        $leafResponse->assertSeeText('Editar ficha');
        $leafResponse->assertSeeText('Agregar dependencia');
        $leafResponse->assertSeeText('Ver en el portal ↗');
        $leafResponse->assertSeeText('Eliminar la unidad no borra sus dependencias');
        $leafResponse->assertSee('action="' . \route('admin.org-units.destroy', $legal->id) . '"', false);
    }

    // ---------------------------------------------------------------- S7 ----

    public function testPublishedUnitUnderADraftAncestorIsFlaggedAndExplained(): void
    {
        $root        = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);
        $draft       = OrgUnit::factory()->childOf($root)->create(['name' => 'Oficina de Tecnología']);
        $published   = OrgUnit::factory()->published()->childOf($draft)->create(['name' => 'Soporte Técnico']);
        $deeperDraft = OrgUnit::factory()->childOf($published)->create(['name' => 'Mesa de Ayuda']);
        $leaf        = OrgUnit::factory()->published()->childOf($deeperDraft)->create(['name' => 'Notificaciones']);

        $response = $this->actingAs($this->editor())->get('/admin/org-units?unidad=' . $leaf->id);

        $response->assertOk();

        // En el árbol, la fila se marca «Publicada oculta».
        $response->assertSeeText('Publicada oculta');

        // En la ficha se avisa, se nombra el ancestro en borrador MÁS CERCANO y
        // se ofrece ir a editarlo.
        $response->assertSeeText('Esta unidad no se ve en el portal');
        $response->assertSeeText('«Mesa de Ayuda»');
        $response->assertSee('href="' . \route('admin.org-units.edit', $deeperDraft->id) . '"', false);
        $response->assertSeeText('No aparece en el portal');

        // La unidad publicada y visible no avisa nada.
        $visible = $this->actingAs($this->editor())->get('/admin/org-units?unidad=' . $root->id);

        $visible->assertOk();
        $visible->assertDontSeeText('Esta unidad no se ve en el portal');
        $visible->assertSee('/organigrama#org-unit-' . $root->id);
    }

    // ---------------------------------------------------------------- S8 ----

    public function testCountsAreDerivedFromTheBranchState(): void
    {
        $root   = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);
        $draftA = OrgUnit::factory()->childOf($root)->create(['name' => 'Oficina A']);
        $draftB = OrgUnit::factory()->childOf($draftA)->create(['name' => 'Unidad B']);
        OrgUnit::factory()->published()->childOf($draftB)->create(['name' => 'Unidad C']);
        OrgUnit::factory()->published()->childOf($root)->create(['name' => 'Unidad D']);

        $response = $this->actingAs($this->editor())->get('/admin/org-units');

        $response->assertOk();

        // 5 totales: 3 publicadas (una de ellas oculta por la cadena de borradores
        // A → B) y 2 en borrador.
        $response->assertSeeText('5 unidades');
        $response->assertSeeText('3 publicadas');
        $response->assertSeeText('2 en borrador');
        $response->assertSeeText('1 publicada oculta');
    }

    // ---------------------------------------------------------------- S9 ----

    public function testArrowsMoveWithinTheLevelAndAnInvalidMoveChangesNothing(): void
    {
        $root = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);

        $first  = OrgUnit::factory()->published()->childOf($root, 0)->create(['name' => 'Asesoría Legal']);
        $second = OrgUnit::factory()->published()->childOf($root, 1)->create(['name' => 'Recaudación']);

        $editor = $this->editor();

        // La flecha ↓ de la primera unidad lleva el padre del nivel y la
        // posición = índice actual + 1, y conserva la selección.
        $listing = $this->actingAs($editor)->get('/admin/org-units?unidad=' . $first->id);

        $listing->assertOk();
        $listing->assertSee('<input type="hidden" name="parent_id" value="' . $root->id . '">', false);
        $listing->assertSee('<input type="hidden" name="position" value="1">', false);
        $listing->assertSee('<input type="hidden" name="unidad" value="' . $first->id . '">', false);

        // Reproducir esa flecha contra el endpoint existente reordena y vuelve
        // al listado con el mensaje de estado y la selección intacta.
        $this->actingAs($editor)
            ->post('/admin/org-units/move', [
                'id'        => $first->id,
                'parent_id' => $root->id,
                'position'  => 1,
                'unidad'    => $first->id,
            ])
            ->assertRedirect('/admin/org-units?unidad=' . $first->id)
            ->assertSessionHas('status', 'Unidad «Asesoría Legal» reubicada correctamente.');

        $this->assertSame(1, $first->fresh()->order);
        $this->assertSame(0, $second->fresh()->order);

        // Un movimiento inválido (bajo una propia dependencia) no cambia nada y
        // muestra el error en el listado.
        $child = OrgUnit::factory()->published()->childOf($second)->create(['name' => 'Dependencia']);

        $this->actingAs($editor)
            ->post('/admin/org-units/move', [
                'id'        => $second->id,
                'parent_id' => $child->id,
                'position'  => 0,
            ])
            ->assertRedirect('/admin/org-units')
            ->assertSessionHas('error', 'No se puede mover una unidad bajo una de sus propias dependencias.');

        $this->assertSame($root->id, $second->fresh()->parent_id);
        $this->assertSame($root->path . '.' . $second->id, $second->fresh()->path);

        $this->actingAs($editor)
            ->get('/admin/org-units')
            ->assertOk()
            ->assertSee('No se puede mover una unidad bajo una de sus propias dependencias.');

        // Tampoco se acepta la unidad a sí misma: el FormRequest del admin
        // responde 422 con el error del campo y no toca la jerarquía.
        $this->actingAs($editor)
            ->post('/admin/org-units/move', ['id' => $second->id, 'parent_id' => $second->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.parent_id.0', 'Una unidad no puede depender de sí misma.');

        $this->assertSame($root->id, $second->fresh()->parent_id);
    }

    // --------------------------------------------------------------- S10 ----

    public function testFiltersNarrowTheTreeAndKeepTheAncestorsThatExplainIt(): void
    {
        $root = OrgUnit::factory()->published()->create([
            'name'       => 'Superintendencia',
            'head_title' => 'Superintendente',
            'head_name'  => 'María Quispe',
        ]);

        OrgUnit::factory()->published()->childOf($root)->create([
            'name'      => 'Asesoría Legal',
            'head_name' => 'Carlos Ríos',
            'email'     => 'legal@sat-ica.gob.pe',
        ]);

        $tech = OrgUnit::factory()->childOf($root)->create(['name' => 'Oficina de Tecnología']);
        OrgUnit::factory()->published()->childOf($tech)->create(['name' => 'Soporte Técnico']);

        $editor = $this->editor();

        // Nombre, cargo, responsable y correo.
        $byName = $this->actingAs($editor)->get('/admin/org-units?search=Legal');
        $byName->assertOk();
        $byName->assertSeeText('Asesoría Legal');
        $byName->assertDontSeeText('Soporte Técnico');
        // El ancestro necesario para entender la jerarquía sigue visible.
        $byName->assertSeeText('Superintendencia');

        $byCargo = $this->actingAs($editor)->get('/admin/org-units?search=Superintendente');
        $byCargo->assertSeeText('Superintendencia');
        $byCargo->assertDontSeeText('Soporte Técnico');

        $this->actingAs($editor)->get('/admin/org-units?search=Ríos')->assertSeeText('Asesoría Legal');
        $this->actingAs($editor)->get('/admin/org-units?search=legal@sat-ica.gob.pe')->assertSeeText('Asesoría Legal');

        // Estados.
        $hidden = $this->actingAs($editor)->get('/admin/org-units?estado=ocultas');
        $hidden->assertSeeText('Soporte Técnico');
        $hidden->assertDontSeeText('Asesoría Legal');

        $draft = $this->actingAs($editor)->get('/admin/org-units?estado=borrador');
        $draft->assertSeeText('Oficina de Tecnología');
        $draft->assertDontSeeText('Asesoría Legal');

        $published = $this->actingAs($editor)->get('/admin/org-units?estado=publicadas');
        $published->assertSeeText('Asesoría Legal');
        $published->assertDontSeeText('Soporte Técnico');

        // Un valor fuera de la lista se ignora: el árbol vuelve a mostrarlo todo.
        $this->actingAs($editor)
            ->get('/admin/org-units?estado=inventado')
            ->assertOk()
            ->assertSeeText('Soporte Técnico')
            ->assertSeeText('Asesoría Legal');

        // Con un filtro el árbol es un subconjunto: se ofrece reordenar con las
        // flechas, no arrastrando (el servidor rechazaría la lista incompleta).
        $byName->assertSee('data-sortable-org', false);
        $byName->assertSee('data-org-position', false);
        $byName->assertSee('class="org-arrow" type="submit"', false);
        $byName->assertDontSee('data-org-drag-handle', false);
    }

    // --------------------------------------------------------------- S11 ----

    public function testEmptyStatesNeverInventUnits(): void
    {
        $editor = $this->editor();

        $empty = $this->actingAs($editor)->get('/admin/org-units');

        $empty->assertOk();
        $empty->assertSeeText('0 unidades');
        $empty->assertSeeText('Todavía no hay unidades orgánicas');
        $empty->assertSee('href="' . \route('admin.org-units.create') . '"', false);
        $empty->assertSeeText('Crear la unidad raíz');
        $empty->assertDontSee('data-sortable-org', false);
        $empty->assertDontSee('id="ficha-titulo"', false);

        OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);

        $noMatch = $this->actingAs($editor)->get('/admin/org-units?search=Recaudación');

        $noMatch->assertOk();
        $noMatch->assertSeeText('Ninguna unidad coincide con el filtro');
        $noMatch->assertSeeText('«Recaudación»');
        $noMatch->assertSeeText('Quitar los filtros');
        $noMatch->assertSee('href="' . \route('admin.org-units.index') . '"', false);
        $noMatch->assertDontSeeText('Superintendencia');
        $noMatch->assertDontSee('id="ficha-titulo"', false);
    }

    // --------------------------------------------------------------- S12 ----

    public function testReorderingStaysKeyboardOperableWithoutInlineStylesOrScripts(): void
    {
        $root = OrgUnit::factory()->published()->create(['name' => 'Superintendencia']);
        OrgUnit::factory()->published()->childOf($root, 0)->create(['name' => 'Asesoría Legal']);
        OrgUnit::factory()->published()->childOf($root, 1)->create(['name' => 'Recaudación']);

        $response = $this->actingAs($this->editor())->get('/admin/org-units');

        $response->assertOk();

        $html = (string) $response->getContent();

        // Las flechas son botones de envío reales (alcanzables con teclado), no
        // elementos que dependan de JavaScript.
        $this->assertGreaterThanOrEqual(
            4,
            \substr_count($html, '<form method="POST" action="' . \route('admin.org-units.move') . '">'),
        );
        $this->assertGreaterThanOrEqual(4, \substr_count($html, 'class="org-arrow" type="submit"'));
        $response->assertSee('aria-label="Bajar Asesoría Legal en su nivel"', false);

        // El asa de arrastre es decoración: nunca el único camino.
        $response->assertSee('class="org-handle"', false);
        $response->assertSee(
            'aria-hidden="true"',
            false,
        );

        // El layout (apilado por debajo de 1100 px, riel de indentación) vive en
        // la hoja compilada; la página no lleva estilos ni scripts en línea.
        $response->assertSee('<body class="satica-admin">', false);
        $response->assertSee('/build/assets/', false);
        $response->assertDontSee('style="', false);
        $response->assertDontSee('onclick=', false);
    }

    // ------------------------------------------------------------ helpers ----

    private function editor(): User
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        return $editor;
    }

    /**
     * Raw markup of one `<select>`, so its options can be asserted exactly.
     */
    private function selectMarkup(TestResponse $response, string $id): string
    {
        $found = \preg_match(
            '#<select id="' . \preg_quote($id, '#') . '".*?</select>#s',
            (string) $response->getContent(),
            $matches,
        );

        $this->assertSame(1, $found, 'The «' . $id . '» select must be rendered.');

        return $matches[0] ?? '';
    }
}
