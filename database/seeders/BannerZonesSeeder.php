<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BannerZone;
use Illuminate\Database\Seeder;

/**
 * Advertising zones of the portal (S8).
 *
 * The four spaces the site actually renders, with their real creative size.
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
        ['key' => 'home-band', 'name' => 'Home · banda media', 'width' => 1280, 'height' => 160],
        ['key' => 'news-sidebar', 'name' => 'Noticias · sidebar', 'width' => 320, 'height' => 480],
        ['key' => 'transparency-foot', 'name' => 'Transparencia · pie', 'width' => 970, 'height' => 90],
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
