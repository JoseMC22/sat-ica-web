<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Admin news module: the editorial tray listing
 * (design/sat-ica-admin-articles/01-bandeja-tabla.html).
 *
 * Every control of that screen maps to a validated query parameter; these
 * tests pin the contract so a redesign never silently breaks filtering, and
 * that the module bar only links to routes that exist.
 *
 * @internal
 *
 * @small
 */
class AdminArticlesListingTest extends TestCase
{
    public function testModuleBarLinksToThePressAreaRoutes(): void
    {
        $user = $this->editor();

        $response = $this->actingAs($user)->get('/admin/articles')->assertOk();

        $response->assertSee(\route('admin.articles.index'), false)
            ->assertSee(\route('admin.banners.index'), false)
            ->assertDontSee(\route('admin.org-units.index'), false)
            ->assertDontSee('/admin/about-pages', false);

        // The current module is marked for assistive tech.
        $response->assertSee('aria-current="page"', false);
    }

    public function testHeaderCountsEveryArticleByStatus(): void
    {
        $user = $this->editor();

        Article::factory()->count(2)->create(['user_id' => $user->id, 'status' => 'published', 'published_at' => \now()]);
        Article::factory()->create(['user_id' => $user->id, 'status' => 'draft', 'published_at' => null]);
        Article::factory()->create(['user_id' => $user->id, 'status' => 'archived', 'published_at' => null]);

        $response = $this->actingAs($user)->get('/admin/articles')->assertOk();

        // "2 publicadas · 1 en borrador · 4 en total"
        $response->assertSee('<b>2</b> publicadas', false)
            ->assertSee('<b>1</b> en borrador', false)
            ->assertSee('<b>4</b> en total', false);
    }

    public function testStatusFilterNarrowsTheListing(): void
    {
        $user = $this->editor();

        Article::factory()->count(3)->create(['user_id' => $user->id, 'status' => 'published', 'published_at' => \now()]);
        Article::factory()->create(['user_id' => $user->id, 'status' => 'draft', 'published_at' => null]);

        $draftOnly = (string) $this->actingAs($user)->get('/admin/articles?status=draft')->assertOk()->getContent();
        $all       = (string) $this->actingAs($user)->get('/admin/articles')->assertOk()->getContent();

        $this->assertSame(1, $this->rows($draftOnly));
        $this->assertSame(4, $this->rows($all));
    }

    public function testUnknownStatusFallsBackToTheFullListing(): void
    {
        $user = $this->editor();

        Article::factory()->count(2)->create(['user_id' => $user->id, 'status' => 'published', 'published_at' => \now()]);

        $html = (string) $this->actingAs($user)->get('/admin/articles?status=not-a-status')->assertOk()->getContent();

        $this->assertSame(2, $this->rows($html));
    }

    public function testLegacySortPairOrdersTheTable(): void
    {
        $user = $this->editor();

        Article::factory()->create(['user_id' => $user->id, 'title' => 'Alfa', 'status' => 'draft']);
        Article::factory()->create(['user_id' => $user->id, 'title' => 'Zeta', 'status' => 'draft']);

        $content = (string) $this->actingAs($user)->get('/admin/articles?sort=title&direction=ASC')->assertOk()->getContent();

        $this->assertLessThan(
            \mb_strpos($content, 'Zeta'),
            \mb_strpos($content, 'Alfa'),
            'title ASC must render Alfa before Zeta',
        );
    }

    public function testCombinedSortPairStillWorks(): void
    {
        $user = $this->editor();

        Article::factory()->create(['user_id' => $user->id, 'title' => 'Alfa', 'status' => 'draft']);
        Article::factory()->create(['user_id' => $user->id, 'title' => 'Zeta', 'status' => 'draft']);

        $content = (string) $this->actingAs($user)->get('/admin/articles?sort=title:asc')->assertOk()->getContent();

        $this->assertLessThan(\mb_strpos($content, 'Zeta'), \mb_strpos($content, 'Alfa'));
    }

    public function testNonWhitelistedSortFallsBackWithoutError(): void
    {
        $user = $this->editor();

        Article::factory()->create(['user_id' => $user->id, 'title' => 'Alfa', 'status' => 'draft']);

        $this->actingAs($user)->get('/admin/articles?sort=password&direction=ASC')->assertOk();
    }

    public function testEmptyListingExplainsWhatToDo(): void
    {
        $user = $this->editor();

        Article::factory()->create(['user_id' => $user->id, 'title' => 'Zeta', 'status' => 'draft']);

        $response = $this->actingAs($user)->get('/admin/articles?search=no-existe-nada')->assertOk();

        $this->assertSame(0, $this->rows((string) $response->getContent()));
        $response->assertSee('No se encontraron artículos', false);
    }

    public function testDraftRowsAreNotPresentedAsPublic(): void
    {
        $user = $this->editor();

        Article::factory()->create([
            'user_id'      => $user->id,
            'title'        => 'Borrador sin publicar',
            'slug'         => 'borrador-sin-publicar',
            'status'       => 'draft',
            'published_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/admin/articles')->assertOk();

        // No public link for something the portal never shows.
        $response->assertDontSee(\route('noticias.show', 'borrador-sin-publicar'), false)
            ->assertSee('No visible', false);
    }

    public function testPublishedDateFollowsTheArtboardFormat(): void
    {
        $user = $this->editor();

        Article::factory()->create([
            'user_id'      => $user->id,
            'title'        => 'Calendario de vencimientos de enero 2026',
            'status'       => 'published',
            'published_at' => Carbon::parse('2026-01-05 09:12:00'),
        ]);

        // The artboard prints "05 ene 2026, 09:12": Spanish month, no leading
        // zero on the day, 24h time.
        $this->actingAs($user)->get('/admin/articles')->assertOk()
            ->assertSee('05 ene 2026, 09:12', false);
    }

    public function testActionsColumnHasAVisibleHeader(): void
    {
        $user = $this->editor();

        Article::factory()->create(['user_id' => $user->id, 'status' => 'draft']);

        // The artboard shows the ACCIONES header; a screen-reader-only label
        // leaves the last column headless for sighted users.
        $this->actingAs($user)->get('/admin/articles')->assertOk()
            ->assertSee('<th scope="col">Acciones</th>', false);
    }

    public function testSortSelectLabelsTheColumnsInSpanish(): void
    {
        $user = $this->editor();

        Article::factory()->create(['user_id' => $user->id, 'status' => 'draft']);

        $response = $this->actingAs($user)->get('/admin/articles')->assertOk();

        // Labels are Spanish; the submitted values stay the whitelisted column
        // names the controller validates (S7 sort contract).
        $response->assertSee('<option value="published_at"', false)
            ->assertSee('>Fecha de publicación</option>', false)
            ->assertSee('>Fecha de creación</option>', false)
            ->assertSee('>Última actualización</option>', false)
            ->assertSee('>Título</option>', false)
            ->assertDontSee('>created_at</option>', false);
    }

    /**
     * The tray shows the photograph each news item carries, so a row is
     * recognised without opening the editor.
     */
    public function testListingShowsTheThumbnailOfTheArticlesThatHaveAnImage(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/bandeja.webp', 'contenido');

        $editor = $this->editor();

        Article::factory()->create([
            'user_id'    => $editor->id,
            'image_path' => 'articles/bandeja.webp',
        ]);

        $url = Storage::disk('public')->url('articles/bandeja.webp');

        $this->actingAs($editor)
            ->get(\route('admin.articles.index'))
            ->assertOk()
            ->assertSee('class="thumb"', false)
            ->assertSee('src="' . $url . '"', false);
    }

    /**
     * Without a photograph there is nothing to draw: the row keeps the same
     * shape instead of showing a broken-image placeholder.
     */
    public function testListingDrawsNoThumbnailWhenNoArticleHasAnImage(): void
    {
        $editor = $this->editor();

        Article::factory()->create([
            'user_id'    => $editor->id,
            'image_path' => null,
        ]);

        $this->actingAs($editor)
            ->get(\route('admin.articles.index'))
            ->assertOk()
            ->assertDontSee('class="thumb"', false);
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        return $user;
    }

    private function rows(string $html): int
    {
        return \substr_count($html, 'class="t-title"');
    }
}
