<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Role matrix created by the `insert_roles_and_permissions` migration, as
 * documented in SECURITY.md.
 *
 * The matrix is not seed data: the project ships none, and the migration is what
 * makes `php artisan migrate` leave a fresh install with the authorization
 * contract the policies read.
 * The press role (`editor`) is the single newsroom of the SAT ICA: it writes
 * the news, the advertising and the org chart. The institutional pages module
 * and the `transparencia` role that existed only to reach it were retired in
 * odd/tasks/admin-remove-pages.md, so neither the permissions nor the role
 * may come back through the seeder.
 *
 * @internal
 *
 * @small
 */
class RoleMatrixTest extends TestCase
{
    /**
     * Least-privilege expectation per newsroom role: the matrix may grow, but
     * never silently, and never for the roles that were not part of a decision.
     */
    private const EXPECTED = [
        'editor' => [
            'articles.view', 'articles.create', 'articles.edit',
            'articles.own.edit', 'articles.own.delete', 'articles.publish',
            'categories.manage', 'tags.manage',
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

    public function testNewsroomRolesKeepTheirExactPermissionSet(): void
    {
        foreach (self::EXPECTED as $role => $expected) {
            \sort($expected);

            $this->assertSame($expected, $this->permissionNames($role), "role {$role} drifted");
        }
    }

    public function testPressRoleGainsNoUserAdministrationPermissions(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $forbidden = [
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'users.impersonate', 'roles.manage', 'permissions.manage',
            'audit.view', 'settings.manage', 'backup.manage',
        ];

        foreach ($forbidden as $permission) {
            $this->assertFalse(
                $editor->can($permission),
                "editor must not hold {$permission}",
            );
        }
    }

    public function testAdministrativeRolesKeepTheirDocumentedShape(): void
    {
        // The two administrative roles are documented by size and by what they
        // deliberately lack, which is what a careless `->givePermissionTo()`
        // would break first.
        $admin = $this->permissionNames('admin');
        $this->assertCount(24, $admin);

        // The categories screen of the news module (S3) requires this
        // permission, so the administrator has to keep it: dropping it from
        // the matrix would lock the panel's own role out of the screen.
        $this->assertContains('categories.manage', $admin);

        foreach (['users.impersonate', 'settings.manage', 'backup.manage'] as $withheld) {
            $this->assertNotContains($withheld, $admin);
        }

        $this->assertCount(27, $this->permissionNames('super-admin'));
    }

    /**
     * @return array<int, string>
     */
    private function permissionNames(string $role): array
    {
        $names = Role::findByName($role, 'web')->permissions->pluck('name')->all();

        \sort($names);

        return $names;
    }
}
