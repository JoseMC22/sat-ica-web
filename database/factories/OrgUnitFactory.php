<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\OrgUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrgUnit>
 */
class OrgUnitFactory extends Factory
{
    protected $model = OrgUnit::class;

    /**
     * Define the model's default state.
     *
     * `path` and `depth` stay null on purpose: App\Models\OrgUnit completes
     * them from `parent_id` once the row (and its primary key) exists.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id'    => null,
            'name'         => 'Unidad orgánica ' . $this->faker->unique()->numerify('###'),
            'qualified_id' => null,
            'head_title'   => null,
            'head_name'    => null,
            'photo_path'   => null,
            'email'        => null,
            'phone'        => null,
            'order'        => 0,
            'path'         => null,
            'depth'        => 0,
            'published'    => false,
        ];
    }

    /**
     * A unit that is publicly visible (when its ancestors are too).
     */
    public function published(): static
    {
        return $this->state(['published' => true]);
    }

    /**
     * A unit below an existing one, at the given sibling position.
     */
    public function childOf(OrgUnit $parent, int $order = 0): static
    {
        return $this->state([
            'parent_id' => $parent->getKey(),
            'order'     => $order,
        ]);
    }
}
