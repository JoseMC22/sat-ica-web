<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * First administrative account of a deployment.
 *
 * The project ships no seeders and no seed data on purpose, but production still
 * needs one account that can open the panel. This command replaces the old
 * `AdminUserSeeder`: it creates (or promotes) that single account from the deploy
 * environment, so the plaintext password never touches git and is stored only as
 * a bcrypt hash.
 *
 * Roles and permissions are not touched here: they come from the
 * `insert_roles_and_permissions` migration.
 *
 *     ADMIN_EMAIL=tu.correo@sat-ica.gob.pe ADMIN_PASSWORD='UnaClaveLarga12+' \
 *       php artisan admin:create --role=admin
 *
 * Re-running promotes the matching email instead of failing: a fresh password
 * replaces the old hash and the requested role is added (nothing is removed).
 */
class CreateAdmin extends Command
{
    /**
     * Roles this bootstrap is allowed to grant.
     *
     * @var list<string>
     */
    private const ALLOWED_ROLES = ['super-admin', 'admin', 'editor'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create
                            {--email= : Cuenta administrativa (por defecto ADMIN_EMAIL)}
                            {--password= : Clave en claro; se guarda sólo su hash (por defecto ADMIN_PASSWORD)}
                            {--name= : Nombre visible (por defecto ADMIN_NAME)}
                            {--role= : super-admin, admin o editor (por defecto ADMIN_ROLE, o admin)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crea o promueve la primera cuenta administrativa del despliegue (sin seeders)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = \mb_strtolower(\trim((string) ($this->option('email') ?: \config('deploy.admin.email'))));

        if ($email === '' || ! \filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Falta un correo válido: usá --email o ADMIN_EMAIL. No se hizo ningún cambio.');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: \config('deploy.admin.password'));

        if (\strlen($password) < 12) {
            $this->error('La clave debe tener al menos 12 caracteres. No se hizo ningún cambio.');

            return self::FAILURE;
        }

        $roleName = (string) ($this->option('role') ?: \config('deploy.admin.role') ?: 'admin');

        if (! \in_array($roleName, self::ALLOWED_ROLES, true)) {
            $this->error("Rol desconocido «{$roleName}»: usá super-admin, admin o editor. No se hizo ningún cambio.");

            return self::FAILURE;
        }

        if (! Role::query()->where('name', $roleName)->where('guard_name', 'web')->exists()) {
            $this->error("El rol «{$roleName}» no existe: corré `php artisan migrate` primero. No se hizo ningún cambio.");

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: \config('deploy.admin.name') ?: 'Administrador SAT Ica');

        $user    = User::query()->where('email', $email)->first();
        $created = $user === null;

        if ($created) {
            $user = User::query()->create([
                'name'              => $name,
                'email'             => $email,
                'email_verified_at' => \now(),
                'password'          => Hash::make($password),
            ]);
        } else {
            // Bootstrap re-run: the fresh password replaces the old hash and the
            // role is added. Nothing is removed (least privilege on re-runs).
            $user->forceFill(['password' => Hash::make($password)])->save();
        }

        $user->assignRole($roleName);

        $this->info(\sprintf(
            'Cuenta «%s» %s con el rol «%s».',
            $email,
            $created ? 'creada' : 'actualizada',
            $roleName,
        ));

        return self::SUCCESS;
    }
}
