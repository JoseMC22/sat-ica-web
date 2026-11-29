<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AboutPage;
use Illuminate\Database\Seeder;

/**
 * Canonical pages of the "Quiénes Somos" module (S10).
 *
 * The five keys are the contract with the public templates, so the seeder only
 * guarantees that each page *exists*: it never overwrites content an editor has
 * already written, and it never publishes on the institution's behalf (every
 * page is created unpublished and the editorial team decides what goes live).
 */
class AboutPagesSeeder extends Seeder
{
    /**
     * Default pages, key => heading.
     *
     * @var array<string, string>
     */
    private const PAGES = [
        'mision'        => 'Misión',
        'vision'        => 'Visión',
        'valores'       => 'Valores',
        'historia'      => 'Historia',
        'transparencia' => 'Transparencia y acceso a la información pública',
    ];

    public function run(): void
    {
        foreach (self::PAGES as $key => $title) {
            AboutPage::query()->firstOrCreate(
                ['key' => $key],
                [
                    'title'     => $title,
                    'published' => false,
                ],
            );
        }
    }
}
