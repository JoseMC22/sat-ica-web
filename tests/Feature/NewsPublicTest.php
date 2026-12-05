<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use Tests\TestCase;

/**
 * Public news routes (home teaser, paginated index and detail).
 *
 * @internal
 *
 * @small
 */
class NewsPublicTest extends TestCase
{
    public function testIndexPaginatesPublishedArticlesNewestFirst(): void
    {
        foreach (\range(1, 8) as $i) {
            Article::factory()->published()->create([
                'title'        => 'Noticia ' . $i,
                'slug'         => 'noticia-' . $i,
                'published_at' => \now()->subDays($i),
            ]);
        }

        $response = $this->get('/noticias');

        $response->assertOk();
        $response->assertSee('Noticia 1');
        $response->assertSee('Paginación de noticias', false);
        $response->assertSee('/noticias?page=2', false);
        $response->assertDontSee('Noticia 7');
    }

    public function testTheEmptyHomeNoLongerClaimsTheNewsModuleIsInPreparation(): void
    {
        // The news module is live: with nothing published yet the home explains
        // that, instead of announcing a module that already ships.
        $this->get('/')
            ->assertOk()
            ->assertSee('Todavía no hay noticias publicadas.')
            ->assertDontSee('Módulo de noticias en preparación');
    }

    public function testIndexNeverShowsDraftOrUndatedArticles(): void
    {
        Article::factory()->create(['title' => 'Borrador oculto', 'slug' => 'borrador-oculto']);
        Article::factory()->create(['title' => 'Sin fecha oculta', 'slug' => 'sin-fecha', 'status' => 'published', 'published_at' => null]);
        Article::factory()->create(['title' => 'Futura oculta', 'slug' => 'futura', 'published_at' => \now()->addDay()]);

        $this->get('/noticias')
            ->assertOk()
            ->assertDontSee('Borrador oculto')
            ->assertDontSee('Sin fecha oculta')
            ->assertDontSee('Futura oculta');
    }

    public function testShowHidesFutureDatedArticles(): void
    {
        Article::factory()->create(['title' => 'Programada', 'slug' => 'programada', 'published_at' => \now()->addDay()]);

        $this->get('/noticias/programada')->assertNotFound();
    }

    public function testShowRendersThePublishedArticleBySlug(): void
    {
        Article::factory()->published()->create([
            'title'   => 'Calendario de vencimientos enero',
            'slug'    => 'calendario-vencimientos',
            'excerpt' => 'Fechas oficiales de pago.',
            'content' => '<p>El calendario completo de enero.</p>',
        ]);

        $this->get('/noticias/calendario-vencimientos')
            ->assertOk()
            ->assertSee('Calendario de vencimientos enero')
            ->assertSee('El calendario completo de enero.');
    }

    public function testShowHidesNonPublishedSlugs(): void
    {
        Article::factory()->create(['title' => 'Borrador', 'slug' => 'borrador-secreto']);

        $this->get('/noticias/borrador-secreto')->assertNotFound();
    }

    public function testHomeTeasesTheThreeNewestPublishedArticles(): void
    {
        foreach (\range(1, 5) as $i) {
            Article::factory()->published()->create([
                'title'        => 'Teaser ' . $i,
                'slug'         => 'teaser-' . $i,
                'published_at' => \now()->subDays($i),
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Teaser 1')
            ->assertSee('Teaser 3')
            ->assertDontSee('Teaser 4');
    }
}
