<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AboutPage;
use App\Models\LegalDocument;
use App\Models\OrgUnit;
use App\Models\TransparencyItem;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Public institutional pages: "Quiénes Somos", the transparency portal and the
 * normativa listing, with the strict markup rules of S3.
 *
 * These pages are served by closures in routes/web.php that read the models
 * directly; they are not part of the admin module retired in
 * odd/tasks/admin-remove-pages.md.
 *
 * @internal
 *
 * @small
 */
class AboutPagesTest extends TestCase
{
    public function testPublicAboutPageRendersPublishedSectionsAndHidesUnpublished(): void
    {
        AboutPage::factory()->published()->forSection('mision')->create([
            'title'   => 'Misión institucional',
            'content' => '<p>Recaudar tributos con transparencia.</p>',
        ]);

        AboutPage::factory()->published()->forSection('valores')->create([
            'title'   => 'Valores institucionales',
            'content' => '<p>Integridad y servicio.</p>',
        ]);

        // Unpublished page: invisible, even though the public template knows it.
        AboutPage::factory()->forSection('historia')->create([
            'title'   => 'Historia en borrador',
            'content' => '<p>Contenido no publicado.</p>',
        ]);

        // Published, but not one of the four sections of this page.
        AboutPage::factory()->published()->create([
            'key'   => 'otra-pagina',
            'title' => 'Otra pagina publicada',
        ]);

        OrgUnit::factory()->published()->create([
            'name'       => 'Intendencia de Recaudación',
            'head_title' => 'Intendente de Recaudación',
            'head_name'  => 'Ana Quispe Ramos',
            'email'      => 'recaudacion@sat-ica.gob.pe',
            'phone'      => '+51 056 234567',
        ]);

        OrgUnit::factory()->create([
            'name'       => 'Unidad en borrador',
            'head_title' => 'Cargo en borrador',
        ]);

        $response = $this->get('/quienes-somos');

        $response->assertOk();
        $response->assertSee('Quiénes Somos');
        $response->assertSee('Misión institucional');
        $response->assertSee('Recaudar tributos con transparencia.', false);
        $response->assertSee('Valores institucionales');

        // Anchorable sections + in-page table of contents (no JavaScript).
        $response->assertSee('id="mision"', false);
        $response->assertSee('aria-labelledby="mision-titulo"', false);
        $response->assertSee('href="#mision"', false);
        $response->assertSee('href="#valores"', false);
        $response->assertSee('Contenido de esta página');

        // Directive team: published top-level head, unit name and position.
        $response->assertSee('href="#equipo-directivo"', false);
        $response->assertSee('Intendencia de Recaudación');
        $response->assertSee('Intendente de Recaudación');

        // Nothing unpublished and no contact data reach the public document.
        $response->assertDontSee('Historia en borrador');
        $response->assertDontSee('Contenido no publicado.');
        $response->assertDontSee('Otra pagina publicada');
        $response->assertDontSee('Unidad en borrador');
        $response->assertDontSee('Cargo en borrador');
        $response->assertDontSee('recaudacion@sat-ica.gob.pe');
        $response->assertDontSee('+51 056 234567');
    }

    public function testTransparenciaListsPublishedItemsWithDownloadLinkAndHidesUnpublished(): void
    {
        Storage::fake('public');

        // The generic institutional block: an about page with the transparency key.
        AboutPage::factory()->published()->create([
            'key'     => AboutPage::TRANSPARENCY_KEY,
            'title'   => 'Información pública de oficio',
            'content' => '<p>Publicamos de oficio la información señalada por ley.</p>',
        ]);

        TransparencyItem::factory()->published()->create([
            'title'         => 'Presupuesto institucional 2026',
            'description'   => '<p>Ejecución presupuestal trimestral.</p>',
            'document_path' => 'transparency-items/presupuesto-2026.pdf',
        ]);

        TransparencyItem::factory()->create([
            'title'         => 'Borrador de transparencia',
            'document_path' => 'transparency-items/borrador.pdf',
        ]);

        $response = $this->get('/transparencia');

        $response->assertOk();
        $response->assertSee('Información pública de oficio');
        $response->assertSee('Publicamos de oficio la información señalada por ley.', false);
        $response->assertSee('Presupuesto institucional 2026');
        $response->assertSee('Ejecución presupuestal trimestral.', false);
        $response->assertSee('storage/transparency-items/presupuesto-2026.pdf', false);
        // The download link announces the format to screen-reader users.
        $response->assertSee('aria-label="Descargar Presupuesto institucional 2026 (archivo PDF)"', false);

        $response->assertDontSee('Borrador de transparencia');
        $response->assertDontSee('borrador.pdf');
    }

    public function testNormativaGroupsPublishedDocumentsByTypeAndFiltersWithQueryString(): void
    {
        LegalDocument::factory()->published()->create([
            'title'         => 'Ley de transparencia y acceso a la información pública',
            'slug'          => 'ley-de-transparencia',
            'document_type' => 'ley',
            'file_path'     => 'legal-documents/ley-de-transparencia.pdf',
        ]);

        LegalDocument::factory()->published()->create([
            'title'         => 'Resolución de superintendencia 001-2026',
            'slug'          => 'resolucion-001-2026',
            'document_type' => 'resolucion',
            'file_path'     => 'legal-documents/resolucion-001-2026.pdf',
        ]);

        LegalDocument::factory()->create([
            'title'         => 'Norma en borrador',
            'slug'          => 'norma-en-borrador',
            'document_type' => 'norma',
            'file_path'     => 'legal-documents/norma-borrador.pdf',
        ]);

        $response = $this->get('/normativa');

        $response->assertOk();
        $response->assertSee('Ley de transparencia y acceso a la información pública');
        $response->assertSee('Resolución de superintendencia 001-2026');

        // Groups are labelled sections: the heading ids are the aria reference.
        $response->assertSee('aria-labelledby="normativa-ley-titulo"', false);
        $response->assertSee('aria-labelledby="normativa-resolucion-titulo"', false);
        $response->assertSee('storage/legal-documents/ley-de-transparencia.pdf', false);
        $response->assertSee('aria-label="Descargar Ley de transparencia y acceso a la información pública (archivo PDF)"', false);

        // Unpublished documents never reach the public document.
        $response->assertDontSee('Norma en borrador');
        $response->assertDontSee('norma-borrador.pdf');

        // ?type= filter: a bound query string parameter, no JavaScript.
        $filtered = $this->get('/normativa?type=ley');

        $filtered->assertOk();
        $filtered->assertSee('Ley de transparencia y acceso a la información pública');
        $filtered->assertDontSee('Resolución de superintendencia 001-2026');
        $filtered->assertDontSee('aria-labelledby="normativa-resolucion-titulo"', false);

        // An unknown value falls back to the full listing instead of failing.
        $unknown = $this->get('/normativa?type=inexistente');

        $unknown->assertOk();
        $unknown->assertSee('Ley de transparencia y acceso a la información pública');
        $unknown->assertSee('Resolución de superintendencia 001-2026');
    }
}
