<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Banner;
use App\Models\BannerZone;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    protected $model = Banner::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'banner_zone_id' => BannerZone::factory(),
            'title'          => \rtrim($this->faker->unique()->sentence(4), '.'),
            'alt_text'       => $this->faker->sentence(6),
            'link_url'       => null,
            'is_clickable'   => false,
            'image_path'     => 'banners/' . Str::random(40) . '.webp',
            'weight'         => 1,
            'starts_at'      => null,
            'ends_at'        => null,
            'status'         => 'draft',
            'impressions'    => 0,
            'clicks'         => 0,
        ];
    }

    /**
     * A banner that is publicly visible right now.
     *
     * States are plain arrays (not closures): the framework rebinds state
     * closures with `bindTo()`, which a static closure cannot accept, and this
     * project's style rules require static closures.
     */
    public function published(): static
    {
        return $this->state([
            'status'    => 'published',
            'starts_at' => \now()->subDay(),
            'ends_at'   => \now()->addDay(),
        ]);
    }

    /**
     * A banner whose window already closed and whose lifecycle is finished.
     */
    public function expired(): static
    {
        return $this->state([
            'status'    => 'expired',
            'starts_at' => \now()->subDays(30),
            'ends_at'   => \now()->subDays(2),
        ]);
    }

    /**
     * A banner with an explicit scheduling window.
     */
    public function dated(DateTimeInterface $startsAt, DateTimeInterface $endsAt): static
    {
        return $this->state([
            'status'    => 'published',
            'starts_at' => $startsAt,
            'ends_at'   => $endsAt,
        ]);
    }
}
