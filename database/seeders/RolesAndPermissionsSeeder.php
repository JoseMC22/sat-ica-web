<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Role & permission matrix per SECURITY.md (least privilege).
     */
    public function run(): void
    {
        \app('cache')->forget(\config('permission.cache.key'));

        $permissions = [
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

            // Pages (about/transparency)
            'pages.view', 'pages.edit',

            // Users & system
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'users.impersonate', 'roles.manage', 'permissions.manage',
            'audit.view', 'settings.manage', 'backup.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roles = [
            'super-admin' => $permissions,
            'admin'       => \array_diff($permissions, [
                'users.impersonate', 'settings.manage', 'backup.manage',
            ]),
            'editor' => [
                'articles.view', 'articles.create', 'articles.edit',
                'articles.own.edit', 'articles.own.delete', 'articles.publish',
                'categories.manage', 'tags.manage',

                // Product-owner decision (2026-12-02): the press area manages
                // advertising and the org chart too, not only the news items.
                'banners.view', 'banners.create', 'banners.edit',
                'banners.delete', 'banners.track',
                'orgchart.view', 'orgchart.manage',

                // Same decision: the institutional pages (pages, normativa,
                // transparency) are reachable for prensa through the role
                // gate, so the matrix grants the matching permissions instead
                // of contradicting the routes.
                'pages.view', 'pages.edit',
            ],
            'author' => [
                'articles.view', 'articles.create', 'articles.own.edit',
                'articles.own.delete',
            ],
            'publicidad' => [
                'banners.view', 'banners.create', 'banners.edit',
                'banners.delete', 'banners.track',
            ],
            'transparencia' => [
                'pages.view', 'pages.edit', 'orgchart.view',
            ],
        ];

        foreach ($roles as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }
    }
}
