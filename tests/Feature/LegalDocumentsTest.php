<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\LegalDocument;
use App\Models\TransparencyItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Institutional normativa (S10): admin CRUD with document uploads and the
 * public grouped listing.
 *
 * The uploaded document keeps its original bytes: App\Services\SecureFileUpload
 * ::uploadDocument() validates the extension, the MIME type and the magic bytes
 * but never re-encodes to WebP (S3, additive to the image pipeline).
 *
 * @internal
 *
 * @small
 */
class LegalDocumentsTest extends TestCase
{
    /**
     * Minimal but real PDF header, enough for finfo and the magic-byte check.
     */
    private const PDF_CONTENT = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    public function testEditorCanCreateAndUpdateLegalDocumentWithUploadedPdf(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $this->actingAs($editor)
            ->post('/admin/legal-documents', [
                'title'         => 'Ley de transparencia y acceso a la información pública',
                'slug'          => 'ley-de-transparencia',
                'document_type' => 'ley',
                'summary'       => 'Norma que regula el acceso a la información pública.',
                'published'     => '1',
                'published_at'  => '2026-01-15',
                'file'          => UploadedFile::fake()->createWithContent('ley.pdf', self::PDF_CONTENT),
            ])
            ->assertRedirect('/admin/legal-documents');

        $document = LegalDocument::query()->where('slug', 'ley-de-transparencia')->first();

        $this->assertInstanceOf(LegalDocument::class, $document);
        $this->assertSame('ley', $document->document_type);
        $this->assertTrue($document->published);
        $this->assertNotNull($document->published_at);
        $this->assertSame('2026-01-15', $document->published_at->toDateString());

        $path = $document->file_path;

        $this->assertIsString($path);
        $this->assertStringStartsWith('legal-documents/', $path);
        $this->assertStringEndsWith('.pdf', $path);
        Storage::disk('public')->assertExists($path);
        // The official file is stored byte for byte (no WebP re-encoding).
        $this->assertSame(self::PDF_CONTENT, Storage::disk('public')->get($path));

        $this->assertDatabaseHas('audits', [
            'auditable_type' => LegalDocument::class,
            'auditable_id'   => $document->id,
            'event'          => 'created',
        ]);

        // Updating without a new file keeps the stored document.
        $this->actingAs($editor)
            ->put('/admin/legal-documents/' . $document->id, [
                'title'         => 'Ley de transparencia (actualizada)',
                'slug'          => 'ley-de-transparencia',
                'document_type' => 'ley',
                'published'     => '1',
            ])
            ->assertRedirect('/admin/legal-documents');

        $document->refresh();

        $this->assertSame('Ley de transparencia (actualizada)', $document->title);
        $this->assertSame($path, $document->file_path);

        // A new upload replaces the file.
        $this->actingAs($editor)
            ->put('/admin/legal-documents/' . $document->id, [
                'title'         => 'Ley de transparencia (actualizada)',
                'slug'          => 'ley-de-transparencia',
                'document_type' => 'ley',
                'published'     => '1',
                'file'          => UploadedFile::fake()->createWithContent('ley-2026.pdf', self::PDF_CONTENT),
            ])
            ->assertRedirect('/admin/legal-documents');

        $document->refresh();

        $this->assertNotSame($path, $document->file_path);
        Storage::disk('public')->assertExists((string) $document->file_path);
        $this->assertDatabaseHas('audits', [
            'auditable_type' => LegalDocument::class,
            'auditable_id'   => $document->id,
            'event'          => 'updated',
        ]);

        // Destroy is a soft delete: the row and its audit trail survive.
        $this->actingAs($editor)
            ->delete('/admin/legal-documents/' . $document->id)
            ->assertRedirect('/admin/legal-documents');

        $this->assertSoftDeleted('legal_documents', ['id' => $document->id]);
        $this->assertDatabaseHas('audits', [
            'auditable_type' => LegalDocument::class,
            'auditable_id'   => $document->id,
            'event'          => 'deleted',
        ]);
    }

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

    public function testLegalDocumentUploadRejectsFilesOutsideTheDocumentWhitelist(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $payload = [
            'title'         => 'Documento no permitido',
            'slug'          => 'documento-no-permitido',
            'document_type' => 'norma',
        ];

        // 1. Extension outside the whitelist (a PHP file is never a document).
        $this->actingAs($editor)
            ->post('/admin/legal-documents', $payload + [
                'file' => UploadedFile::fake()->createWithContent('script.php', '<?php echo "x";'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        // 2. Allowed-looking extension whose bytes are a different format: the
        //    service checks the real MIME type before storing anything.
        $this->actingAs($editor)
            ->post('/admin/legal-documents', $payload + [
                'file' => UploadedFile::fake()->createWithContent('norma.pdf', 'esto no es un PDF'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        $this->assertDatabaseMissing('legal_documents', ['slug' => 'documento-no-permitido']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function testEditorCanCreateTransparencyItemWithUploadedDocument(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $this->actingAs($editor)
            ->get('/admin/transparency-items')
            ->assertOk()
            ->assertSee('Transparencia');

        $this->actingAs($editor)
            ->get('/admin/transparency-items/create')
            ->assertOk()
            ->assertSee('Nuevo documento de transparencia');

        $this->actingAs($editor)
            ->post('/admin/transparency-items', [
                'title'        => 'Presupuesto institucional 2026',
                'slug'         => 'presupuesto-institucional-2026',
                'description'  => '<p>Ejecución presupuestal <strong>trimestral</strong>.</p>',
                'published'    => '1',
                'published_at' => '2026-02-01',
                'document'     => UploadedFile::fake()->createWithContent('presupuesto-2026.pdf', self::PDF_CONTENT),
            ])
            ->assertRedirect('/admin/transparency-items');

        $item = TransparencyItem::query()->where('slug', 'presupuesto-institucional-2026')->first();

        $this->assertInstanceOf(TransparencyItem::class, $item);
        $this->assertTrue($item->published);
        $this->assertIsString($item->document_path);
        $this->assertStringStartsWith('transparency-items/', $item->document_path);
        $this->assertStringEndsWith('.pdf', $item->document_path);
        Storage::disk('public')->assertExists($item->document_path);
        $this->assertSame('PDF', $item->documentTypeLabel());
        $this->assertDatabaseHas('audits', [
            'auditable_type' => TransparencyItem::class,
            'auditable_id'   => $item->id,
            'event'          => 'created',
        ]);

        // The stored description (sanitized rich text) reaches the public card.
        $this->get('/transparencia')
            ->assertOk()
            ->assertSee('Presupuesto institucional 2026')
            ->assertSee('<strong>trimestral</strong>', false)
            ->assertSee('storage/' . $item->document_path, false)
            ->assertSee('aria-label="Descargar Presupuesto institucional 2026 (archivo PDF)"', false);

        $this->actingAs($editor)
            ->get('/admin/transparency-items/' . $item->id . '/edit')
            ->assertOk()
            ->assertSee('Presupuesto institucional 2026');

        $this->actingAs($editor)
            ->delete('/admin/transparency-items/' . $item->id)
            ->assertRedirect('/admin/transparency-items');

        $this->assertSoftDeleted('transparency_items', ['id' => $item->id]);
        $this->assertDatabaseHas('audits', [
            'auditable_type' => TransparencyItem::class,
            'auditable_id'   => $item->id,
            'event'          => 'deleted',
        ]);
    }
}
