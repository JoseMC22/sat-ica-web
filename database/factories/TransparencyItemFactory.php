<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TransparencyItem;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TransparencyItem>
 */
class TransparencyItemFactory extends Factory
{
    protected $model = TransparencyItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title'         => 'Documento de transparencia ' . $this->faker->unique()->numerify('###'),
            'slug'          => 'transparencia-' . $this->faker->unique()->numerify('####-###'),
            'description'   => '<p>' . $this->faker->paragraph(2) . '</p>',
            'document_path' => 'transparency-items/' . Str::random(40) . '.pdf',
            'published'     => false,
            'published_at'  => null,
        ];
    }

    /**
     * An item that is publicly visible.
     */
    public function published(): static
    {
        return $this->state([
            'published'    => true,
            'published_at' => \now()->subDay(),
        ]);
    }

    /**
     * A published item with an explicit publication date.
     */
    public function dated(DateTimeInterface $publishedAt): static
    {
        return $this->state([
            'published'    => true,
            'published_at' => $publishedAt,
        ]);
    }
}
