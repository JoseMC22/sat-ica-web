<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Role & permission matrix (the one documented in SECURITY.md, least privilege).
 *
 * This used to live in `Database\Seeders\RolesAndPermissionsSeeder`. The project
 * ships no seed data on purpose — a fresh raise must look exactly like an empty
 * install where an editor creates the content — but the matrix is not sample
 * content: it is the authorization contract every policy and `@can` reads, so
 * `php artisan migrate` establishes it and the app stays installable.
 *
 * Idempotent: re-running on a database that already has the rows changes
 * nothing (INSERT IGNORE + role lookup by name), which keeps the cPanel
 * `migrate --force` bootstrap safe.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const PERMISSIONS = [
        // Articles/News
        'articles.view', 'articles.create', 'articles.edit', 'articles.delete',
        'articles.publish', 'articles.own.edit', 'articles.own.delete',

        // Categories/Tags
        'categories.manage', 'tags.manage',

        // Advertising
        'banners.view', 'banners.create', 'banners.edit', 'banners.delete',
        'banners.track', 'zones.manage',

        // Org chart
        'orgchart.view', 'orgchart.manage',

        // Users & system
        'users.view', 'users.create', 'users.edit', 'users.delete',
        'users.impersonate', 'roles.manage', 'permissions.manage',
        'audit.view', 'settings.manage', 'backup.manage',
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::PERMISSIONS as $permission) {
            DB::table('permissions')->insertOrIgnore([
                'name'       => $permission,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        /** @var array<string, list<string>> $roles */
        $roles = [
            'super-admin' => self::PERMISSIONS,
            'admin'       => array_values(array_diff(self::PERMISSIONS, [
                'users.impersonate', 'settings.manage', 'backup.manage',
            ])),
            'editor' => [
                'articles.view', 'articles.create', 'articles.edit',
                'articles.own.edit', 'articles.own.delete', 'articles.publish',
                'categories.manage', 'tags.manage',

                // Product-owner decision (2026-12-02): the press area manages
                // advertising and the org chart too, not only the news items.
                'banners.view', 'banners.create', 'banners.edit',
                'banners.delete', 'banners.track',
                'orgchart.view', 'orgchart.manage',
            ],
            'author' => [
                'articles.view', 'articles.create', 'articles.own.edit',
                'articles.own.delete',
            ],
            'publicidad' => [
                'banners.view', 'banners.create', 'banners.edit',
                'banners.delete', 'banners.track',
            ],
        ];

        foreach ($roles as $name => $permissions) {
            DB::table('roles')->insertOrIgnore([
                'name'       => $name,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $roleId = (int) DB::table('roles')
                ->where('name', $name)
                ->where('guard_name', 'web')
                ->value('id');

            $permissionIds = DB::table('permissions')
                ->whereIn('name', $permissions)
                ->where('guard_name', 'web')
                ->pluck('id');

            foreach ($permissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => (int) $permissionId,
                    'role_id'       => $roleId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $roleIds = DB::table('roles')
            ->whereIn('name', ['super-admin', 'admin', 'editor', 'author', 'publicidad'])
            ->where('guard_name', 'web')
            ->pluck('id');

        DB::table('role_has_permissions')->whereIn('role_id', $roleIds)->delete();
        DB::table('model_has_roles')->whereIn('role_id', $roleIds)->delete();
        DB::table('roles')->whereIn('id', $roleIds)->delete();

        DB::table('permissions')
            ->whereIn('name', self::PERMISSIONS)
            ->where('guard_name', 'web')
            ->delete();
    }
};
