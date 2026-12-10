<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\HeroSection;
use App\Models\OrgUnit;
use App\Models\User;
use Tests\TestCase;

/**
 * One press-area module bar, and "Banners" as the single module that owns the
 * home hero.
 *
 * The bar used to be copied into five Blade files, so the entry added for the
 * hero screen ("Banner principal") vanished as soon as the editor opened any
 * other module. The hero is editorial content of the portada, next to the
 * banners of the `home-hero` zone, so it is edited from the banners module:
 * one bar, one entry, and the hero reachable from the banners listing.
 *
 * Tracked in odd/tasks/hero-principal-editable.md.
 *
 * @internal
 *
 * @small
 */
class AdminNavModulesTest extends TestCase
{
    /**
     * S1: every screen of the press area lists the same three modules and no
     * "Banner principal" entry of its own.
     */
    public function testEveryAdminScreenRendersTheSameModuleBar(): void
    {
        $this->seedHero();

        $editor = $this->editor();

        $screens = [
            '/admin/articles',
            '/admin/banners',
            '/admin/banner-principal',
            '/admin/org-units',
            '/admin/banners/create',
            '/admin/banners/' . Banner::factory()->create()->id . '/edit',
            '/admin/org-units/create',
            '/admin/org-units/' . OrgUnit::factory()->create()->id . '/edit',
        ];

        foreach ($screens as $uri) {
            $html = (string) $this->actingAs($editor)->get($uri)->assertOk()->getContent();

            $bar = $this->moduleBar($html, $uri);

            $this->assertSame(
                ['Noticias', 'Banners'],
                $this->moduleLabels($bar, $uri),
                "module bar differs on {$uri}",
            );
        }
    }

    /**
     * S2: the module of the screen in use is the one marked for assistive tech,
     * and the hero screen is part of the banners module.
     */
    public function testTheCurrentModuleIsMarkedOnEveryScreen(): void
    {
        $this->seedHero();

        $editor = $this->editor();

        $expected = [
            '/admin/articles'         => 'Noticias',
            '/admin/banners'          => 'Banners',
            '/admin/banner-principal' => 'Banners',
        ];

        foreach ($expected as $uri => $label) {
            $html = (string) $this->actingAs($editor)->get($uri)->assertOk()->getContent();

            $bar = $this->moduleBar($html, $uri);

            $this->assertSame(
                [$label],
                $this->currentLabels($bar, $uri),
                "wrong active module on {$uri}",
            );
        }

        // The org chart is not a module of the bar any more: its screen still
        // opens, but no entry claims it.
        $html = (string) $this->actingAs($editor)->get('/admin/org-units')->assertOk()->getContent();

        $this->assertSame([], $this->currentLabels($this->moduleBar($html, '/admin/org-units'), '/admin/org-units'));
    }

    /**
     * The org chart module is built but not announced yet: it has no entry in the
     * bar, so the screen is not reachable from the panel.
     */
    public function testTheOrgChartIsNotAEntryOfTheModuleBar(): void
    {
        $editor = $this->editor();

        foreach (['/admin/articles', '/admin/banners', '/admin/org-units'] as $uri) {
            $html = (string) $this->actingAs($editor)->get($uri)->assertOk()->getContent();

            $this->assertNotContains(
                'Organigrama',
                $this->moduleLabels($this->moduleBar($html, $uri), $uri),
                "the org chart must not be a module entry on {$uri}",
            );
        }
    }

    /**
     * S3: the banners listing opens with the home hero, so the editorial team
     * reaches its editor without a second menu entry.
     */
    public function testTheBannersScreenShowsTheHomeHeroAndLinksToItsEditor(): void
    {
        $hero = $this->seedHero();

        $this->actingAs($this->editor())
            ->get('/admin/banners')
            ->assertOk()
            ->assertSee('Banner principal')
            ->assertSee($hero->title)
            ->assertSee(\route('admin.hero.edit'), false);
    }

    /**
     * S3 (cont.): the hero editor is a child screen, so it offers the way back
     * to the module that owns it.
     */
    public function testTheHeroEditorOffersTheWayBackToBanners(): void
    {
        $this->seedHero();

        $this->actingAs($this->editor())
            ->get('/admin/banner-principal')
            ->assertOk()
            ->assertSee(\route('admin.banners.index'), false);
    }

    private function seedHero(): HeroSection
    {
        HeroSection::query()->delete();

        $hero = HeroSection::current();
        $hero->update(['title' => 'Hero institucional de prueba']);

        return $hero->refresh();
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        return $user;
    }

    /**
     * The markup of the module bar, isolated from the rest of the page: the
     * hero copy also says "Banner principal" and must not be confused with it.
     */
    private function moduleBar(string $html, string $uri): string
    {
        \preg_match('~<nav class="topnav".*?</nav>~s', $html, $matches);

        $this->assertNotEmpty($matches, "no module bar on {$uri}");

        return $matches[0];
    }

    /**
     * @return list<string>
     */
    private function moduleLabels(string $bar, string $uri): array
    {
        \preg_match_all('~<a\s[^>]*>(.*?)</a>~s', $bar, $matches);

        $this->assertCount(2, $matches[1], "module bar does not list the two modules on {$uri}");

        return \array_map('trim', $matches[1]);
    }

    /**
     * @return list<string>
     */
    private function currentLabels(string $bar, string $uri): array
    {
        \preg_match_all('~<a\s[^>]*aria-current="page"[^>]*>(.*?)</a>~s', $bar, $matches);

        return \array_map('trim', $matches[1]);
    }
}
