<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LegalDocument;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LegalDocument>
 */
class LegalDocumentFactory extends Factory
{
    protected $model = LegalDocument::class;

    /**
     * Define the model's default state.
     *
     * `file_path` points at a random storage key that does not exist on the
     * disk: the tests that need a real file use Storage::fake() and upload it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title'         => 'Norma institucional ' . $this->faker->unique()->numerify('###'),
            'slug'          => 'norma-' . $this->faker->unique()->numerify('####-###'),
            'document_type' => 'norma',
            'summary'       => $this->faker->sentence(12),
            'file_path'     => 'legal-documents/' . Str::random(40) . '.pdf',
            'published'     => false,
            'published_at'  => null,
        ];
    }

    /**
     * A document that is publicly visible.
     */
    public function published(): static
    {
        return $this->state([
            'published'    => true,
            'published_at' => \now()->subDay(),
        ]);
    }

    /**
     * A published document with an explicit publication date.
     */
    public function dated(DateTimeInterface $publishedAt): static
    {
        return $this->state([
            'published'    => true,
            'published_at' => $publishedAt,
        ]);
    }
}
