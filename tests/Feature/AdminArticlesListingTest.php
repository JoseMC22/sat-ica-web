<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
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
            ->assertSee(\route('admin.org-units.index'), false)
            ->assertSee(\route('admin.about-pages.index'), false);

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
