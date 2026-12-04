<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BannerZone;
use Database\Seeders\BannerZonesSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Hero carousel of the public home (odd/tasks/admin-remove-pages.md is the
 * previous feature; this one is tracked in odd/tasks/hero-carousel-article-images.md).
 *
 * Contract: slide 1 is always the institutional frontis photograph, the active
 * banners of the `home-hero` zone follow it in display order (highest weight
 * first), and each of those banners carries an editable link whose label
 * defaults to "Ver más…". An external destination opens in a new tab.
 *
 * @internal
 *
 * @small
 */
class PublicHeroCarouselTest extends TestCase
{
    /**
     * The hero carousel is the only public advertising surface, so the seeder
     * declares a single zone: a banner in any other space would never be shown.
     */
    public function testOnlyTheHeroZoneIsSeeded(): void
    {
        $this->seed(BannerZonesSeeder::class);

        $this->assertSame(
            ['home-hero'],
            BannerZone::query()->orderBy('key')->pluck('key')->all(),
            'the seeder must declare the hero zone only',
        );
    }

    public function testHeroKeepsTheFrontisFirstAndListsTheActiveBannersInOrder(): void
    {
        $this->banner('Aviso secundario', ['weight' => 2, 'image_path' => 'demo/banners/secundario.webp']);
        $this->banner('Aviso principal', ['weight' => 9, 'image_path' => 'demo/banners/principal.webp']);

        $html = (string) $this->get('/')->assertOk()->getContent();

        $frontis    = \strpos($html, 'frontis.jpeg');
        $principal  = \strpos($html, 'demo/banners/principal.webp');
        $secundario = \strpos($html, 'demo/banners/secundario.webp');

        $this->assertIsInt($frontis);
        $this->assertIsInt($principal);
        $this->assertIsInt($secundario);

        $this->assertLessThan($principal, $frontis, 'the frontis photograph is slide 1');
        $this->assertLessThan($secundario, $principal, 'highest weight comes first');

        // Neither banner is clickable, so the carousel renders no link at all.
        $this->assertStringNotContainsString('hero-more', $html);
    }

    public function testBannerCtaLabelIsUsedAndExternalLinksOpenInANewTab(): void
    {
        $banner = $this->banner('Campaña externa', [
            'cta_label'    => 'Consultar cronograma',
            'link_url'     => 'https://www.sunat.gob.pe/',
            'is_clickable' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Consultar cronograma')
            // The click goes through the counting endpoint, which validates the
            // destination again before redirecting off-site.
            ->assertSee(\route('banners.click', $banner), false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertDontSee('Ver más…');
    }

    public function testInternalLinksStayInTheSameTab(): void
    {
        $banner = $this->banner('Noticia del portal', [
            'link_url'     => 'http://localhost/noticias',
            'is_clickable' => true,
        ]);

        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('href="' . \route('banners.click', $banner) . '"', $html);
        $this->assertStringNotContainsString('target="_blank"', $html);
    }

    public function testNoActiveBannerMeansNoCarouselControlsAtAll(): void
    {
        // Draft and expired banners never reach the carousel.
        $this->banner('Borrador', ['status' => 'draft']);
        $this->banner('Vencido', ['ends_at' => Carbon::now()->subDay()]);

        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('frontis.jpeg', $html);
        $this->assertStringNotContainsString('data-hero-dot', $html);
        $this->assertStringNotContainsString('data-hero-pause', $html);
        $this->assertStringNotContainsString('demo/banners/', $html);
    }

    /**
     * An active banner in the hero zone.
     *
     * @param array<string, mixed> $attributes
     */
    private function banner(string $title, array $attributes = []): Banner
    {
        $this->seed(BannerZonesSeeder::class);

        $zone = BannerZone::query()->where('key', 'home-hero')->firstOrFail();

        return Banner::query()->create(\array_merge([
            'banner_zone_id' => $zone->getKey(),
            'title'          => $title,
            'image_path'     => 'demo/banners/' . Str::slug($title) . '.webp',
            'is_clickable'   => false,
            'weight'         => 5,
            'starts_at'      => Carbon::now()->subDay(),
            'ends_at'        => Carbon::now()->addMonth(),
            'status'         => 'published',
        ], $attributes));
    }
}
