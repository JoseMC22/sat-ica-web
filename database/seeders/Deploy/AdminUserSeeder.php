<?php

declare(strict_types=1);

namespace Database\Seeders\Deploy;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * First-run admin bootstrap (deploy step 4).
 *
 * Creates (or promotes) the first administrative account directly in the
 * cPanel MySQL database. On shared hosting there is no interactive console or
 * GUI panel; the deploy script runs this seeder once with the credentials
 * supplied via environment variables:
 *
 *   php artisan db:seed --class=Database\\Seeders\\Deploy\\AdminUserSeeder --force \
 *     --env-vars  (see deploy script: ADMIN_EMAIL / ADMIN_PASSWORD)
 *
 * The password arrives from the deploy environment (never committed): it is
 * hashed with bcrypt (config('hashing.driver')) exactly like any other
 * production account and the plaintext is never stored or logged.
 *
 * Re-runs promote the matching email to the given role instead of failing —
 * so a forgotten admin can also be re-granted by re-running the seeder with
 * ADMIN_EMAIL set and a fresh ADMIN_PASSWORD which replaces the old hash.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = \mb_strtolower(\trim((string) \env('ADMIN_EMAIL', '')));

        if ($email === '' || ! \filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->command?->error('ADMIN_EMAIL not set or invalid — aborting the admin bootstrap.');

            return;
        }

        $password = (string) \env('ADMIN_PASSWORD', '');

        // Minimum length policy for the production bootstrap password.
        if (\strlen($password) < 12) {
            $this->command?->error('ADMIN_PASSWORD must be at least 12 characters — aborting (no changes made).');

            return;
        }

        $roleName = (string) \env('ADMIN_ROLE', 'admin');

        $allowedRoles = ['super-admin', 'admin', 'editor'];

        if (! \in_array($roleName, $allowedRoles, true)) {
            $this->command?->error("Unknown ADMIN_ROLE '{$roleName}' — use super-admin, admin or editor.");

            return;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = User::create([
                'name'              => (string) \env('ADMIN_NAME', 'Administrador SAT Ica'),
                'email'             => $email,
                'email_verified_at' => \now(),
                'password'          => Hash::make($password),
                // Filament personalizable; hashed by Laravel's default driver on save.
                'two_factor_secret' => null,
            ]);
            $user->assignRole($roleName);

            $this->command?->info("Admin user '{$email}' CREATED with role '{$roleName}'.");
        } else {
            // Bootstrap re-run: replace the password hash (fresh ADMIN_PASSWORD
            // required) and ensure the requested role is present (least
            // privilege: nothing is removed).
            $user->forceFill(['password' => Hash::make($password)]);
            $user->save();

            if (! $user->hasRole($roleName)) {
                $user->assignRole($roleName);
            }

            $this->command?->info("Admin user '{$email}' UPDATED (password replaced, role ensured: '{$roleName}').");
        }

        // Two-factor: admins are forced into setup by RequireTwoFactor on the
        // first /admin request; no secret is generated here.
        $this->command?->warn('Remember: 2FA setup is required on first /admin access (admin role).');
    }
}
