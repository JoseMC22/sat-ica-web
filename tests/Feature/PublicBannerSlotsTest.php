<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BannerZone;
use Database\Seeders\BannerZonesSeeder;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The advertising zone is rendered by the public site (odd/tasks/public-banners-demo-content.md).
 *
 * Contract: one slot per zone, resolved on the server through
 * BannerRotationService, and only the banners that are published and inside
 * their window. A zone with nothing active renders nothing at all: no empty
 * box, no placeholder text.
 *
 * @internal
 *
 * @small
 */
class PublicBannerSlotsTest extends TestCase
{
    public function testHomeRendersTheActiveBannersOfItsZones(): void
    {
        $hero = $this->activeBanner('home-hero', 'demo/banners/hero.webp', 'Campaña de regularización');
        $band = $this->activeBanner('home-band', 'demo/banners/banda.webp', 'Declara en línea');

        $this->get('/')
            ->assertOk()
            ->assertSee('storage/' . $hero->image_path, false)
            ->assertSee('storage/' . $band->image_path, false)
            ->assertSee('Campaña de regularización')
            ->assertSee('Declara en línea');
    }

    public function testNewsIndexRendersItsSidebarBanner(): void
    {
        $sidebar = $this->activeBanner('news-sidebar', 'demo/banners/sidebar.webp', 'Fraccionamiento de deudas');

        $this->get('/noticias')
            ->assertOk()
            ->assertSee('storage/' . $sidebar->image_path, false)
            ->assertSee('Fraccionamiento de deudas');
    }

    public function testTransparenciaRendersTheFootBanner(): void
    {
        $foot = $this->activeBanner('transparency-foot', 'demo/banners/pie.webp', 'Portal de transparencia');

        $this->get('/transparencia')
            ->assertOk()
            ->assertSee('storage/' . $foot->image_path, false);
    }

    public function testZonesWithNothingActiveRenderNoSlotAtAll(): void
    {
        // Expired, future and draft banners: none of them is a public banner.
        $this->banner('home-hero', 'demo/banners/vencido.webp', ['ends_at' => Carbon::now()->subDay()]);
        $this->banner('home-band', 'demo/banners/futuro.webp', ['starts_at' => Carbon::now()->addDay()]);
        $this->banner('news-sidebar', 'demo/banners/borrador.webp', ['status' => 'draft']);

        foreach (['/', '/noticias', '/transparencia'] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertDontSee('Publicidad institucional')
                ->assertDontSee('demo/banners/');
        }
    }

    /**
     * A published banner inside its window, in the requested zone.
     */
    private function activeBanner(string $zone, string $imagePath, string $title): Banner
    {
        return $this->banner($zone, $imagePath, ['title' => $title, 'alt_text' => $title]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function banner(string $zoneKey, string $imagePath, array $attributes = []): Banner
    {
        $this->seed(BannerZonesSeeder::class);

        $zone = BannerZone::query()->where('key', $zoneKey)->firstOrFail();

        return Banner::query()->create(\array_merge([
            'banner_zone_id' => $zone->getKey(),
            'title'          => 'Banner de zona ' . $zoneKey,
            'image_path'     => $imagePath,
            'is_clickable'   => false,
            'weight'         => 5,
            'starts_at'      => Carbon::now()->subDay(),
            'ends_at'        => Carbon::now()->addMonth(),
            'status'         => 'published',
        ], $attributes));
    }
}
