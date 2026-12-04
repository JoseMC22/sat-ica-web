<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\LegalDocument;
use App\Models\TransparencyItem;
use Tests\TestCase;

/**
 * Public normativa listing and the document/item factories that feed it.
 *
 * The admin CRUD with document uploads that this file used to cover lived in
 * the institutional module retired in odd/tasks/admin-remove-pages.md; the
 * document whitelist itself stays verified at the service level in
 * tests/Security/FileUploadTest.php.
 *
 * @internal
 *
 * @small
 */
class LegalDocumentsTest extends TestCase
{
    public function testPublicNormativaListsOnlyPublishedDocumentsWithDownloadLinks(): void
    {
        LegalDocument::factory()->published()->create([
            'title'         => 'Resolución de superintendencia 001-2026',
            'document_type' => 'resolucion',
            'file_path'     => 'legal-documents/resolucion-001-2026.pdf',
            'summary'       => 'Aprueba el plan anual de trabajo.',
        ]);

        LegalDocument::factory()->create([
            'title'         => 'Directiva en revisión',
            'document_type' => 'directiva',
            'file_path'     => 'legal-documents/directiva-borrador.pdf',
        ]);

        $response = $this->get('/normativa');

        $response->assertOk();
        $response->assertSee('Resolución de superintendencia 001-2026');
        $response->assertSee('Aprueba el plan anual de trabajo.');
        $response->assertSee('storage/legal-documents/resolucion-001-2026.pdf', false);
        $response->assertSee('aria-label="Descargar Resolución de superintendencia 001-2026 (archivo PDF)"', false);
        $response->assertSee('aria-labelledby="normativa-resolucion-titulo"', false);

        $response->assertDontSee('Directiva en revisión');
        $response->assertDontSee('directiva-borrador.pdf');
        $response->assertDontSee('aria-labelledby="normativa-directiva-titulo"', false);
    }

    public function testLegalDocumentFactoryExposesPublishedAndDatedStates(): void
    {
        $draft = LegalDocument::factory()->create();

        $this->assertFalse($draft->published);
        $this->assertNull($draft->published_at);
        $this->assertSame('norma', $draft->document_type);

        $published = LegalDocument::factory()->published()->create();

        $this->assertTrue($published->published);
        $this->assertNotNull($published->published_at);

        $dated = LegalDocument::factory()
            ->dated(\now()->subMonth())
            ->create(['document_type' => 'directiva']);

        $this->assertTrue($dated->published);
        $this->assertNotNull($dated->published_at);
        $this->assertSame(\now()->subMonth()->toDateString(), $dated->published_at->toDateString());

        $item = TransparencyItem::factory()->dated(\now()->subWeek())->create();

        $this->assertTrue($item->published);
        $this->assertNotNull($item->published_at);
    }
}
