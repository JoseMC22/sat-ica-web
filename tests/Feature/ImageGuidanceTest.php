<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Tests\TestCase;

/**
 * Every upload surface declares the size and the format the page really uses
 * (S2): the press staff adds the photographs themselves and needs the numbers
 * up front so nothing arrives pixelated.
 *
 * The declared sizes match the rendered geometry: the hero crops 4:1 at
 * 1280 × 320, the news card and article crop 16:9, and the org chart paints the
 * portrait inside a 1:1 circle.
 *
 * @internal
 *
 * @small
 */
class ImageGuidanceTest extends TestCase
{
    public function testTheBannerFormDeclaresTheHeroCreativeSize(): void
    {
        $this->actingAs($this->editor())
            ->get('/admin/banners/create')
            ->assertOk()
            ->assertSee('1920 × 480')
            ->assertSee('1280 × 320')
            ->assertSee('WebP');
    }

    public function testTheArticleEditorDeclaresTheCardPhotoSize(): void
    {
        $article = Article::factory()->create();

        $this->actingAs($this->editor())
            ->get('/admin/articles/' . $article->getKey() . '/edit')
            ->assertOk()
            ->assertSee('1600 × 900')
            ->assertSee('1200 × 675');
    }

    public function testTheOrgUnitFormDeclaresTheAvatarSize(): void
    {
        $this->actingAs($this->editor())
            ->get('/admin/org-units/create')
            ->assertOk()
            ->assertSee('800 × 800')
            ->assertSee('400 × 400');
    }

    private function editor(): User
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        return $editor;
    }
}
