<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Banner;
use App\Models\BannerZone;
use Illuminate\Database\Eloquent\Collection;

/**
 * Weighted banner rotation (S8).
 *
 * Selection is proportional to the `weight` column (1..100) among the banners
 * that are published, inside their scheduling window and assigned to the
 * requested zone. The pick is made with a single cumulative-weight draw per
 * slot: no column is mutated, no state is stored between requests, and the
 * same request therefore gets one coherent rotation decision per template
 * slot (deterministic per draw, never a re-roll loop).
 *
 * The entropy source is injectable so tests can pin the draw without touching
 * the production path, which always uses `random_int()`.
 */
final class BannerRotationService
{
    /**
     * @var callable(int, int): int
     */
    private $draw;

    /**
     * @param callable(int, int): int|null $draw
     */
    public function __construct(?callable $draw = null)
    {
        $this->draw = $draw ?? static fn (int $min, int $max): int => \random_int($min, $max);
    }

    /**
     * Banners of a zone in display order, for the hero carousel.
     *
     * Unlike selectForZone(), the order is deterministic on purpose: a
     * carousel must not reshuffle between requests, and the weight is read as
     * "position": highest weight first, oldest first on ties.
     *
     * @return Collection<int, Banner>
     */
    public function carouselForZone(BannerZone|string $zone, int $limit = 5): Collection
    {
        $zoneModel = $zone instanceof BannerZone
            ? $zone
            : BannerZone::query()->where('key', $zone)->first();

        if (! $zoneModel instanceof BannerZone) {
            return new Collection;
        }

        return Banner::query()
            ->active()
            ->where('banner_zone_id', $zoneModel->getKey())
            ->orderByDesc('weight')
            ->orderBy('id')
            ->limit(\max(1, $limit))
            ->get();
    }

    /**
     * Banners to render for a zone, best weighted candidates first.
     *
     * @return Collection<int, Banner>
     */
    public function selectForZone(BannerZone|string $zone, ?int $limit = 1): Collection
    {
        $limit = \max(1, $limit ?? 1);

        $zoneModel = $zone instanceof BannerZone
            ? $zone
            : BannerZone::query()->where('key', $zone)->first();

        if (! $zoneModel instanceof BannerZone) {
            return new Collection;
        }

        /** @var array<int, Banner> $remaining */
        $remaining = Banner::query()
            ->active()
            ->where('banner_zone_id', $zoneModel->getKey())
            ->orderBy('id')
            ->get()
            ->all();

        $selected = [];

        while ($remaining !== [] && \count($selected) < $limit) {
            $draw   = ($this->draw)(1, $this->totalWeight($remaining));
            $cursor = 0;

            foreach ($remaining as $index => $banner) {
                $cursor += $this->weight($banner);

                if ($draw <= $cursor) {
                    $selected[] = $banner;
                    unset($remaining[$index]);

                    break;
                }
            }

            $remaining = \array_values($remaining);
        }

        return new Collection($selected);
    }

    /**
     * @param array<int, Banner> $banners
     */
    private function totalWeight(array $banners): int
    {
        return \array_sum(\array_map(fn (Banner $banner): int => $this->weight($banner), $banners));
    }

    /**
     * Clamped rotation weight: anything outside 1..100 counts as its bound.
     */
    private function weight(Banner $banner): int
    {
        return \max(1, \min(100, (int) $banner->weight));
    }
}
