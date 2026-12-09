<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Models\Audit;
use Tests\TestCase;

/**
 * Admin news module: the focused editor
 * (design/sat-ica-admin-article-edit/01-editor-enfocado.html).
 *
 * The editor is the write side of the artboard: the slug freezes after the
 * first publication (S3), authorship decides who may open and save it (S4),
 * an invalid submission comes back with a summary and the typed content (S5),
 * archiving is a status change and not a delete (S6) and the tray links to the
 * screen on the rows the current role may edit (S8).
 *
 * @internal
 *
 * @small
 */
class AdminArticleEditTest extends TestCase
{
    // ------------------------------------------------------------------
    // S1 / S2 / S7 — screen shape
    // ------------------------------------------------------------------

    public function testEditScreenRendersTheArtboardParts(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->published()->create([
            'user_id' => $editor->id,
            'title'   => 'Calendario de vencimientos de enero 2026',
        ]);

        $response = $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk();

        $response
            // Miga, encabezado con badge de estado y metadatos de edición.
            ->assertSee(\route('admin.articles.index'), false)
            ->assertSee('Volver a Noticias')
            ->assertSee('Editar noticia')
            ->assertSee('Publicado')
            ->assertSee('Última edición')
            ->assertSee($editor->name)
            // Barra de acciones.
            ->assertSee('Cambios sin guardar')
            ->assertSee('Ver en el sitio')
            ->assertSee('Guardar borrador')
            ->assertSee('Guardar cambios')
            // Columna principal.
            ->assertSee('Contenido')
            ->assertSee('Título')
            ->assertSee('Slug (URL)')
            ->assertSee('Resumen')
            ->assertSee('Cuerpo de la noticia')
            // Columna lateral.
            ->assertSee('Publicación')
            ->assertSee('Estado')
            ->assertSee('Fecha de publicación')
            ->assertSee('Organización')
            ->assertSee('Categoría')
            ->assertSee('Permisos')
            ->assertSee('Zona de riesgo')
            ->assertSee('Archivar artículo');
    }

    public function testEditScreenOffersTheFeaturedImageControl(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->published()->create(['user_id' => $editor->id]);

        // S5 of odd/tasks/hero-carousel-article-images.md: the article carries
        // its own photo, so the editor offers the upload control and the form
        // can actually send the file.
        $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('Imagen destacada')
            ->assertSee('id="image"', false)
            ->assertSee('type="file"', false)
            ->assertSee('accept="image/jpeg,image/png,image/webp"', false)
            ->assertSee('enctype="multipart/form-data"', false);
    }

    /**
     * The editor shows the stored photograph, not only its path: whoever is about
     * to replace the featured image has to recognise the one the news item carries
     * today. Without a photograph there is nothing to preview.
     */
    public function testEditScreenPreviewsTheStoredImageOnlyWhenThereIsOne(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/vigente.webp', 'contenido');

        $editor = $this->editor();

        $withImage = Article::factory()->published()->create([
            'user_id'    => $editor->id,
            'image_path' => 'articles/vigente.webp',
        ]);

        $withoutImage = Article::factory()->published()->create([
            'user_id'    => $editor->id,
            'image_path' => null,
        ]);

        $url = Storage::disk('public')->url('articles/vigente.webp');

        $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $withImage))
            ->assertOk()
            ->assertSee('<img', false)
            ->assertSee('src="' . $url . '"', false)
            ->assertSee('id="image-preview"', false)
            ->assertSee('Imagen actual: articles/vigente.webp');

        $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $withoutImage))
            ->assertOk()
            ->assertDontSee($url, false)
            ->assertDontSee('id="image-preview"', false);
    }

    public function testPermissionsCardDescribesTheCurrentRole(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create(['user_id' => $editor->id]);

        $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('permite editar y publicar cualquier artículo de la redacción');
    }

    // ------------------------------------------------------------------
    // S3 — the slug is frozen after the first publication
    // ------------------------------------------------------------------

    public function testPublishedArticleShowsTheSlugLockedWithTheExplanation(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->published()->create([
            'user_id' => $editor->id,
            'slug'    => 'calendario-vencimientos-enero-2026',
        ]);

        $html = (string) $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(
            'El slug queda fijo después de publicar para no romper los enlaces que ya circulan.',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<input\b[^>]*id="slug"[^>]*\bdisabled\b/',
            $html,
            'A published article must render its slug field disabled.',
        );
    }

    public function testDraftArticleKeepsTheSlugEditable(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create(['user_id' => $editor->id, 'status' => 'draft']);

        $html = (string) $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk()
            ->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/<input\b[^>]*id="slug"[^>]*\bdisabled\b/',
            $html,
            'A draft article must keep its slug editable.',
        );
    }

    public function testPublishedArticleIgnoresAnySubmittedSlug(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->published()->create([
            'user_id' => $editor->id,
            'title'   => 'Calendario de vencimientos de enero 2026',
            'slug'    => 'calendario-vencimientos-enero-2026',
        ]);

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'title' => 'Calendario de vencimientos de febrero 2026',
                'slug'  => 'slug-secuestrado',
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $article->refresh();

        $this->assertSame('calendario-vencimientos-enero-2026', $article->slug);
        $this->assertSame('Calendario de vencimientos de febrero 2026', $article->title);
    }

    public function testArchivedArticleAlsoIgnoresAnySubmittedSlug(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create([
            'user_id' => $editor->id,
            'title'   => 'Aviso archivado',
            'slug'    => 'aviso-archivado',
            'status'  => 'archived',
        ]);

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'slug' => 'aviso-archivado-dos',
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $this->assertSame('aviso-archivado', $article->refresh()->slug);

        // An archived article locks the slug too, and the danger zone no
        // longer offers archiving again.
        $html = (string) $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('Artículo archivado')
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<input\b[^>]*id="slug"[^>]*\bdisabled\b/',
            $html,
            'An archived article must render its slug field disabled.',
        );
    }

    public function testDraftArticleAcceptsANewSlug(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create([
            'user_id' => $editor->id,
            'slug'    => 'borrador-inicial',
            'status'  => 'draft',
        ]);

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'slug' => 'borrador-renombrado',
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $this->assertSame('borrador-renombrado', $article->refresh()->slug);
    }

    // ------------------------------------------------------------------
    // S4 — authorship
    // ------------------------------------------------------------------

    public function testEditorOpensAndSavesAnotherAuthorsArticle(): void
    {
        $editor  = $this->editor();
        $author  = $this->editor();
        $article = Article::factory()->published()->create([
            'user_id' => $author->id,
            'title'   => 'Nota de otra persona',
            'slug'    => 'nota-de-otra-persona',
        ]);

        // The press area is one newsroom (S10): any editor may open any item.
        $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk();

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'title' => 'Título corregido por prensa',
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $this->assertSame('Título corregido por prensa', $article->fresh()->title);
    }

    public function testAdminCanEditAnotherAuthorsArticle(): void
    {
        $admin   = $this->admin();
        $author  = $this->editor();
        $article = Article::factory()->create([
            'user_id' => $author->id,
            'title'   => 'Nota de otra persona',
            'slug'    => 'nota-de-otra-persona',
        ]);

        $this->actingAs($admin)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk();

        $this->actingAs($admin)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'title' => 'Nota corregida por administración',
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $this->assertSame('Nota corregida por administración', $article->refresh()->title);
    }

    // ------------------------------------------------------------------
    // S5 — validation feedback
    // ------------------------------------------------------------------

    public function testInvalidSubmissionComesBackWithASummaryAndTheTypedContent(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create([
            'user_id' => $editor->id,
            'title'   => 'Título anterior',
            'excerpt' => 'Resumen anterior',
            'slug'    => 'titulo-anterior',
        ]);

        $response = $this->actingAs($editor)
            ->from(\route('admin.articles.edit', $article))
            ->followingRedirects()
            ->put(\route('admin.articles.update', $article), [
                'title'   => 'Título enviado que no se guardó',
                'slug'    => 'titulo-anterior',
                'excerpt' => \str_repeat('a', 512),
                'content' => '',
                'status'  => 'draft',
            ]);

        // Nothing was stored.
        $article->refresh();
        $this->assertSame('Título anterior', $article->title);
        $this->assertSame('Resumen anterior', $article->excerpt);

        $page = $response->assertOk();

        $page->assertSee('No se guardó el artículo', false)
            // One summary link per invalid field.
            ->assertSee('href="#excerpt"', false)
            ->assertSee('href="#content"', false)
            // The field is flagged and its message is associated.
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="excerpt-error"', false)
            // The content the user typed is still in the form.
            ->assertSee('Título enviado que no se guardó', false)
            ->assertSee(\str_repeat('a', 512), false);
    }

    public function testSuccessfulSaveReturnsToTheListingWithAStatusMessage(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create([
            'user_id'      => $editor->id,
            'title'        => 'Calendario de enero 2026',
            'slug'         => 'calendario-de-enero-2026',
            'status'       => 'draft',
            'published_at' => null,
        ]);

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'title' => 'Calendario de vencimientos de enero 2026',
            ]))
            ->assertRedirect(\route('admin.articles.index'))
            ->assertSessionHas('status');

        $article->refresh();

        $this->assertSame('Calendario de vencimientos de enero 2026', $article->title);
    }

    public function testPublishingSetsThePublicationDateAndKeepsTheSlug(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create([
            'user_id'      => $editor->id,
            'slug'         => 'aviso-de-prueba',
            'status'       => 'draft',
            'published_at' => null,
        ]);

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'status'       => 'published',
                'published_at' => null,
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $article->refresh();

        $this->assertSame('published', $article->status);
        $this->assertSame('aviso-de-prueba', $article->slug);
        $this->assertNotNull($article->published_at);
    }

    // ------------------------------------------------------------------
    // S6 — archiving is a status change, not a delete
    // ------------------------------------------------------------------

    public function testArchiveActionMarksTheArticleArchivedWithoutDeletingIt(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->published()->create([
            'user_id' => $editor->id,
            'slug'    => 'nota-a-archivar',
        ]);

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'archive' => '1',
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $this->assertSame('archived', $article->refresh()->status);
        $this->assertNotNull(
            Article::withTrashed()->find($article->id),
            'Archiving must not soft delete the article.',
        );
        $this->assertNull(Article::withTrashed()->find($article->id)?->deleted_at);
    }

    // ------------------------------------------------------------------
    // S8 — the tray links to the editor
    // ------------------------------------------------------------------

    public function testListingOffersAnEditLinkOnEveryRowForAdmins(): void
    {
        $admin   = $this->admin();
        $author  = $this->editor();
        $own     = Article::factory()->create(['user_id' => $admin->id]);
        $foreign = Article::factory()->create(['user_id' => $author->id]);

        $this->actingAs($admin)
            ->get(\route('admin.articles.index'))
            ->assertOk()
            ->assertSee(\route('admin.articles.edit', $own), false)
            ->assertSee(\route('admin.articles.edit', $foreign), false);
    }

    public function testListingOffersEditLinksOnEveryRowForEditors(): void
    {
        $editor  = $this->editor();
        $author  = $this->editor();
        $own     = Article::factory()->create(['user_id' => $editor->id]);
        $foreign = Article::factory()->create(['user_id' => $author->id]);

        $response = $this->actingAs($editor)
            ->get(\route('admin.articles.index'))
            ->assertOk();

        $response->assertSee(\route('admin.articles.edit', $own), false);
        $response->assertSee(\route('admin.articles.edit', $foreign), false);
    }

    public function testListingKeepsThePublicLinkNextToTheNewEditAction(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->published()->create([
            'user_id' => $editor->id,
            'slug'    => 'nota-visible-en-el-portal',
        ]);

        // PRESERVE: the actions cell still offers the public link, now next to
        // the editor entry point.
        $this->actingAs($editor)
            ->get(\route('admin.articles.index'))
            ->assertOk()
            ->assertSee('>Editar</a>', false)
            ->assertSee(\route('admin.articles.edit', $article), false)
            ->assertSee(\route('noticias.show', 'nota-visible-en-el-portal'), false);
    }

    /**
     * A complete, valid update payload for the given article.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    public function testSlugStaysFrozenAfterUnpublishingWithAClearedDate(): void
    {
        $editor = $this->editor();

        $article = Article::factory()->published()->create([
            'user_id' => $editor->id,
            'slug'    => 'enlace-publicado',
        ]);

        // Unpublish and wipe the date in the same submit: the publication
        // evidence must survive, otherwise the slug becomes rewritable and a
        // URL that already circulates breaks.
        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'status'       => 'draft',
                'published_at' => '',
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $this->assertNotNull($article->fresh()->published_at);

        $html = (string) $this->actingAs($editor)
            ->get(\route('admin.articles.edit', $article))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<input\b[^>]*id="slug"[^>]*\bdisabled\b/', $html);

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, ['slug' => 'enlace-nuevo']))
            ->assertRedirect(\route('admin.articles.index'));

        $this->assertSame('enlace-publicado', $article->fresh()->slug);
    }

    public function testSavingKeepsTheStoredPublicationTime(): void
    {
        $editor = $this->editor();

        $article = Article::factory()->published()->create([
            'user_id'      => $editor->id,
            'published_at' => Carbon::parse('2026-01-05 09:12:00'),
        ]);

        // The form only carries a date; saving must not truncate the published
        // time to midnight (the listing and the screen show it).
        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, [
                'title'        => 'Calendario de vencimientos de enero 2026',
                'published_at' => '2026-01-05',
            ]))
            ->assertRedirect(\route('admin.articles.index'));

        $this->assertSame('2026-01-05 09:12:00', $article->fresh()->published_at?->format('Y-m-d H:i:s'));
    }

    public function testRolesOutsideThePressAreaCannotReachTheEditor(): void
    {
        $owner   = $this->editor();
        $article = Article::factory()->published()->create([
            'user_id' => $owner->id,
            'title'   => 'Nota de prensa',
            'slug'    => 'nota-de-prensa',
        ]);

        $editUrl = \route('admin.articles.edit', $article);
        $putUrl  = \route('admin.articles.update', $article);

        // Guest: the auth middleware sends it to the panel sign-in.
        $this->get($editUrl)->assertRedirect();
        $this->put($putUrl, $this->payload($article))->assertRedirect();

        // Every remaining non-editor role is kept out of the article module.
        foreach (['publicidad', 'author'] as $roleName) {
            $outsider = User::factory()->create();
            $outsider->assignRole($roleName);

            $this->actingAs($outsider)->get($editUrl)->assertForbidden();
            $this->actingAs($outsider)
                ->put($putUrl, $this->payload($article, ['title' => 'Título secuestrado']))
                ->assertForbidden();
        }

        $this->assertSame('Nota de prensa', $article->fresh()->title);
    }

    public function testSavingIsRecordedInTheAuditTrail(): void
    {
        $editor  = $this->editor();
        $author  = $this->editor();
        $article = Article::factory()->published()->create(['user_id' => $author->id]);

        $this->actingAs($editor)
            ->put(\route('admin.articles.update', $article), $this->payload($article, ['title' => 'Corregida por prensa']))
            ->assertRedirect(\route('admin.articles.index'));

        // Without per-author ownership, the trail is what keeps the change
        // attributable to the person who saved it (S10).
        $audit = Audit::query()
            ->where('auditable_type', Article::class)
            ->where('auditable_id', $article->getKey())
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($editor->getKey(), (int) $audit->user_id);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function payload(Article $article, array $overrides = []): array
    {
        return \array_merge([
            'title'        => $article->title,
            'slug'         => $article->slug,
            'excerpt'      => $article->excerpt,
            'content'      => $article->content,
            'category_id'  => $article->category_id,
            'status'       => $article->status,
            'published_at' => $article->published_at?->toDateString(),
        ], $overrides);
    }
}
