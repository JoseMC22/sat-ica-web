<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Intentionally empty.
 *
 * This project ships **no seed data**: the database must come up exactly like a
 * fresh install, with no institutional pages, no advertising zone, no hero row,
 * no categories and no demo content. Everything an editor needs is created from
 * the panel, and the authorization matrix (roles and permissions) is not seed
 * data — it is created by the `insert_roles_and_permissions` migration, so
 * `php artisan migrate` alone leaves the app installable.
 *
 * `php artisan db:seed` therefore succeeds without writing anything. If a
 * deployment needs the first admin user, create it explicitly:
 *
 *     php artisan tinker
 *     >>> App\Models\User::create([...])->assignRole('super-admin');
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Nothing to seed on purpose. See the class docblock.
    }
}
