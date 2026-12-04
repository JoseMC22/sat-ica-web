<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Featured image of a news item on the public portal (S5).
 *
 * «en los cards del apartado de noticias en la pagina publica deben verse
 * imagenes de la noticia en si»: the news item carries its own photograph,
 * uploaded from the press panel through the shared image pipeline, the card
 * shows it cropped, and an item without a photograph keeps the decorative
 * figure the artboards use (never a broken-image icon).
 *
 * @internal
 *
 * @small
 */
class ArticleImageTest extends TestCase
{
    /**
     * The home teaser shows the same photograph, and only the teasers without
     * one keep the decorative figure.
     */
    public function testTheHomeTeaserShowsThePhotographToo(): void
    {
        Storage::fake('public');

        $editor = $this->editor();

        Storage::disk('public')->put('articles/con-foto.webp', 'contenido');

        Article::factory()->published()->create([
            'user_id'      => $editor->id,
            'title'        => 'Con fotografía',
            'slug'         => 'con-fotografia',
            'image_path'   => 'articles/con-foto.webp',
            'published_at' => Carbon::now()->subDay(),
        ]);

        Article::factory()->published()->create([
            'user_id'      => $editor->id,
            'title'        => 'Sin fotografía',
            'slug'         => 'sin-fotografia',
            'published_at' => Carbon::now()->subDays(2),
        ]);

        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('storage/articles/con-foto.webp', $html);
        $this->assertStringContainsString('loading="lazy"', $html);

        // Exactly one decorative figure survives: the article without a photo.
        $this->assertSame(1, \substr_count($html, 'Imagen ilustrativa del aviso'));
    }

    /**
     * An uploaded photograph is stored as WebP and rendered by the card.
     */
    public function testUploadingAnImageStoresAWebpAndTheCardAndDetailRenderIt(): void
    {
        Storage::fake('public');

        $this->actingAs($this->editor())
            ->post(\route('admin.articles.store'), [
                'title'        => 'Campaña tributaria 2026',
                'slug'         => 'campana-tributaria-2026',
                'excerpt'      => 'El SAT Ica informa el calendario de la campaña.',
                'content'      => '<p>Calendario completo de la campaña.</p>',
                'status'       => 'published',
                'published_at' => null,
                'image'        => UploadedFile::fake()->image('frontis.jpg', 1280, 720),
            ])
            ->assertRedirect(\route('admin.articles.index'));

        $article = Article::query()->where('slug', 'campana-tributaria-2026')->firstOrFail();

        // The shared pipeline converted the upload to WebP under a random name.
        $this->assertIsString($article->image_path);
        $this->assertStringEndsWith('.webp', $article->image_path);
        Storage::disk('public')->assertExists($article->image_path);

        // The public card shows that file, cropped and lazily loaded.
        $card = $this->singleCard('/noticias');

        $this->assertDoesNotMatchRegularExpression(
            '/<svg\b/',
            $card,
            'A card with a photograph must not keep the decorative SVG.',
        );

        $image = $this->imgTag($card);

        $this->assertStringContainsString($article->image_path, $image);
        $this->assertMatchesRegularExpression('/\bloading="lazy"/', $image);

        // The detail page shows the same file in the article header plate.
        $detail = (string) $this->get(\route('noticias.show', $article->slug))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<div class="artfig"[^>]*>\s*<img\b[^>]*src="[^"]*' . \preg_quote($article->image_path, '/') . '[^"]*"/',
            $detail,
            'The detail page must render the uploaded news photograph.',
        );
    }

    /**
     * Without a photograph the card keeps the decorative figure.
     */
    public function testAnArticleWithoutAnImageKeepsTheDecorativeFigure(): void
    {
        Article::factory()->published()->create([
            'title'   => 'Aviso sin fotografía',
            'slug'    => 'aviso-sin-fotografia',
            'excerpt' => 'La noticia no trae imagen propia.',
        ]);

        $card = $this->singleCard('/noticias');

        $this->assertMatchesRegularExpression('/<div class="fig"[^>]*>/', $card);
        $this->assertMatchesRegularExpression('/<svg\b/', $card);
        $this->assertStringNotContainsString('<img', $card);
    }

    /**
     * PRESERVE: the rest of the shared card and the detail body are unchanged.
     */
    public function testTheCardAndTheDetailPageKeepTheirCurrentContent(): void
    {
        $article = Article::factory()->published()->create([
            'title'        => 'Calendario de vencimientos enero',
            'slug'         => 'calendario-vencimientos-enero',
            'excerpt'      => 'Fechas oficiales de pago del mes.',
            'content'      => '<p>El calendario completo de enero.</p>',
            'published_at' => Carbon::parse('2026-01-05 09:12:00'),
        ]);

        $card = $this->singleCard('/noticias');

        $this->assertStringContainsString('Calendario de vencimientos enero', $card);
        $this->assertStringContainsString('Fechas oficiales de pago del mes.', $card);
        $this->assertStringContainsString('<time datetime="2026-01-05">05/01/2026</time>', $card);
        $this->assertStringContainsString(\route('noticias.show', $article->slug), $card);
        $this->assertStringContainsString('Ver más', $card);

        $this->get(\route('noticias.show', $article->slug))
            ->assertOk()
            ->assertSee('El calendario completo de enero.');
    }

    /**
     * The editor replaces the photograph of an existing news item.
     */
    public function testTheEditorReplacesTheStoredPhotograph(): void
    {
        Storage::fake('public');

        $editor  = $this->editor();
        $article = Article::factory()->published()->create([
            'title' => 'Cronograma de pagos',
            'slug'  => 'cronograma-de-pagos',
        ]);

        $this->actingAs($editor)
            ->put(
                \route('admin.articles.update', $article),
                $this->payload($article, ['image' => UploadedFile::fake()->image('cronograma.png', 800, 450)]),
            )
            ->assertRedirect(\route('admin.articles.index'));

        $article->refresh();

        $this->assertIsString($article->image_path);
        $this->assertStringEndsWith('.webp', $article->image_path);
        Storage::disk('public')->assertExists($article->image_path);

        $this->assertStringContainsString($article->image_path, $this->imgTag($this->singleCard('/noticias')));
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * The only news card rendered by the public listing.
     */
    private function singleCard(string $uri): string
    {
        $html = (string) $this->get($uri)->assertOk()->getContent();

        $matches = [];
        \preg_match_all('/<article class="newscard">.*?<\/article>/s', $html, $matches);

        $this->assertCount(1, $matches[0], 'The listing must render exactly one news card.');

        return $matches[0][0];
    }

    /**
     * The first `<img>` tag of a fragment, as written in the markup.
     */
    private function imgTag(string $html): string
    {
        $matches = [];
        \preg_match('/<img\b[^>]*>/', $html, $matches);

        $this->assertNotSame('', $matches[0] ?? '', 'Expected an <img> element.');

        return $matches[0];
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        return $user;
    }

    /**
     * A complete, valid update payload for the given article.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function payload(Article $article, array $overrides = []): array
    {
        return \array_merge([
            'title'        => $article->title,
            'excerpt'      => $article->excerpt,
            'content'      => $article->content,
            'category_id'  => $article->category_id,
            'status'       => $article->status,
            'published_at' => $article->published_at?->toDateString(),
        ], $overrides);
    }
}
