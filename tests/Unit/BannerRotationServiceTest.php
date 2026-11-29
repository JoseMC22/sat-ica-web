<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Banner;
use App\Models\BannerZone;
use App\Services\BannerRotationService;
use Tests\TestCase;

/**
 * Weighted banner rotation (S8).
 *
 * @internal
 *
 * @small
 */
class BannerRotationServiceTest extends TestCase
{
    public function testSelectForZoneHonorsDateWindow(): void
    {
        $zone = BannerZone::factory()->create(['key' => 'header']);

        $active = Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'starts_at'      => \now()->subHours(2),
            'ends_at'        => \now()->addHours(2),
        ]);

        Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'starts_at'      => \now()->addDays(3),
            'ends_at'        => \now()->addDays(10),
        ]);

        Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'starts_at'      => \now()->subDays(10),
            'ends_at'        => \now()->subMinute(),
        ]);

        $selected = \app(BannerRotationService::class)->selectForZone($zone, 10);

        $this->assertSame([$active->id], $selected->pluck('id')->all());
    }

    public function testSelectForZoneHonorsPublishedStatus(): void
    {
        $zone = BannerZone::factory()->create(['key' => 'sidebar']);

        $published = Banner::factory()->published()->create(['banner_zone_id' => $zone->id]);

        $drafts = Banner::factory()->count(3)->create([
            'banner_zone_id' => $zone->id,
            'status'         => 'draft',
        ]);

        $selected = \app(BannerRotationService::class)->selectForZone('sidebar', 10);

        $this->assertSame([$published->id], $selected->pluck('id')->all());
        $this->assertNotContains($drafts->first()?->id, $selected->pluck('id')->all());
    }

    public function testHeavierWeightIsChosenMoreOften(): void
    {
        $zone = BannerZone::factory()->create(['key' => 'footer']);

        $heavy = Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'weight'         => 100,
        ]);

        Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'weight'         => 1,
        ]);

        $service  = \app(BannerRotationService::class);
        $draws    = 50;
        $selected = 0;

        for ($i = 0; $i < $draws; $i++) {
            if ($service->selectForZone('footer')->first()?->id === $heavy->id) {
                $selected++;
            }
        }

        // Loose inequality on purpose: proportional selection, not a fixed
        // distribution. 100:1 weights must favour the heavier banner clearly.
        $this->assertGreaterThan((int) ($draws * 0.6), $selected);
    }
}
