<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BannerZone;
use Illuminate\Database\Seeder;

/**
 * Advertising zones of the portal (S8).
 *
 * A single zone, by product decision (2026-12): the hero carousel of the home
 * is the only advertising space the site renders, so a banner in any other
 * space would never be visible. The artboards still define the other spaces
 * (home band, news sidebar, transparency footer); if one is implemented later,
 * add it here with its real creative size.
 *
 * Created once and never overwritten: the zone is the unit of work of the
 * press area, and its id is what every banner points to.
 */
class BannerZonesSeeder extends Seeder
{
    /**
     * @var array<int, array{key: string, name: string, width: int, height: int}>
     */
    private const ZONES = [
        ['key' => 'home-hero', 'name' => 'Home · hero', 'width' => 1280, 'height' => 320],
    ];

    public function run(): void
    {
        foreach (self::ZONES as $zone) {
            BannerZone::query()->firstOrCreate(
                ['key' => $zone['key']],
                ['name' => $zone['name'], 'width' => $zone['width'], 'height' => $zone['height']],
            );
        }
    }
}
