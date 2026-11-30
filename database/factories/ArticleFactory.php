<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    protected $model = Article::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = \rtrim($this->faker->unique()->sentence(6), '.');

        return [
            'user_id'      => User::factory(),
            'category_id'  => null,
            'title'        => $title,
            'slug'         => Str::slug($title) . '-' . Str::lower(Str::random(6)),
            'excerpt'      => $this->faker->sentence(12),
            'content'      => '<p>' . $this->faker->paragraph() . '</p>',
            'status'       => 'draft',
            'published_at' => null,
        ];
    }

    /**
     * A published article (visible on the public site).
     *
     * States are plain arrays (not closures): the framework rebinds state
     * closures and PHP refuses to bind an instance to a static closure.
     */
    public function published(): static
    {
        return $this->state([
            'status'       => 'published',
            'published_at' => \now(),
        ]);
    }
}
