<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Production-safe on purpose: it only creates the advertising zone the site
     * renders and the canonical institutional pages. Demo news, banners and org
     * units live in DemoContentSeeder and are loaded explicitly, so a deploy never
     * ends up with test content:
     *
     *     php artisan db:seed --class=DemoContentSeeder
     */
    public function run(): void
    {
        // Roles and permissions (RBAC): the panel needs them on a fresh install.
        $this->call(RolesAndPermissionsSeeder::class);

        // Canonical "Quiénes Somos" pages (S10): created once, never overwritten.
        $this->call(AboutPagesSeeder::class);

        // Advertising zone of the portal (S8): the only space the site renders.
        $this->call(BannerZonesSeeder::class);

        // Editable hero of the home page (S1): created once, never overwritten.
        $this->call(HeroSectionSeeder::class);
    }
}
