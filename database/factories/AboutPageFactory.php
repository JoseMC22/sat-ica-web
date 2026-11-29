<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AboutPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AboutPage>
 */
class AboutPageFactory extends Factory
{
    protected $model = AboutPage::class;

    /**
     * Define the model's default state.
     *
     * Pages start unpublished: the public site only renders reviewed content.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key'       => $this->faker->unique()->slug(2),
            'title'     => 'Página institucional ' . $this->faker->unique()->numerify('###'),
            'content'   => '<p>' . $this->faker->paragraph(3) . '</p>',
            'excerpt'   => $this->faker->sentence(10),
            'published' => false,
        ];
    }

    /**
     * A page that is publicly visible.
     */
    public function published(): static
    {
        return $this->state(['published' => true]);
    }

    /**
     * One of the canonical sections, with its institutional heading.
     *
     * @param string $key one of App\Models\AboutPage::SECTIONS
     */
    public function forSection(string $key): static
    {
        return $this->state([
            'key'   => $key,
            'title' => AboutPage::SECTIONS[$key] ?? \ucfirst($key),
        ]);
    }
}
