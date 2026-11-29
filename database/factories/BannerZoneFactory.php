<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BannerZone;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BannerZone>
 */
class BannerZoneFactory extends Factory
{
    protected $model = BannerZone::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = Str::slug($this->faker->unique()->words(2, true));

        return [
            'name'   => Str::headline($key),
            'key'    => $key,
            'width'  => 970,
            'height' => 250,
        ];
    }
}
