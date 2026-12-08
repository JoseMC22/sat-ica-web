<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HeroSection;
use Illuminate\Database\Seeder;

/**
 * Editable hero of the home page ("banner principal", S1).
 *
 * Created once with the copy the portada shows today and never overwritten: the
 * editorial team owns the hero after the first deploy, so a re-run of the seeder
 * must not undo their texts (S3). No background image is seeded: without an
 * upload the view keeps rendering the frontis photograph.
 */
class HeroSectionSeeder extends Seeder
{
    public function run(): void
    {
        if (HeroSection::query()->exists()) {
            return;
        }

        HeroSection::query()->create(HeroSection::defaults());
    }
}
