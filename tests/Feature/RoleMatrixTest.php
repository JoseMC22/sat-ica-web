<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Role matrix of Database\Seeders\RolesAndPermissionsSeeder, as documented in
 * SECURITY.md.
 *
 * The press role (`editor`) is the single newsroom of the SAT ICA: it writes
 * the news, the advertising and the org chart, and also the institutional
 * pages of "Quiénes Somos" (product-owner decision, 2026-12-02). The same
 * decision keeps user administration out of that role.
 *
 * @internal
 *
 * @small
 */
class RoleMatrixTest extends TestCase
{
    /**
     * Least-privilege expectation per role: the matrix may grow, but never
     * silently, and never for the roles that were not part of the decision.
     */
    private const EXPECTED = [
        'editor' => [
            'articles.view', 'articles.create', 'articles.edit',
            'articles.own.edit', 'articles.own.delete', 'articles.publish',
            'categories.manage', 'tags.manage',
            'banners.view', 'banners.create', 'banners.edit',
            'banners.delete', 'banners.track',
            'orgchart.view', 'orgchart.manage',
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
        'transparencia' => ['pages.view', 'pages.edit', 'orgchart.view'],
    ];

    public function testPressRoleHoldsTheInstitutionalPagesPermissions(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        // The institutional content module (pages, normativa, transparency)
        // is reachable for prensa through the role gate; the permission matrix
        // must say the same thing instead of contradicting it.
        $this->assertTrue($editor->can('pages.view'), 'editor must hold pages.view');
        $this->assertTrue($editor->can('pages.edit'), 'editor must hold pages.edit');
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

    public function testRolesOutsideTheDecisionKeepTheirExactPermissionSet(): void
    {
        foreach (['author', 'publicidad', 'transparencia'] as $role) {
            $expected = self::EXPECTED[$role];
            \sort($expected);

            $this->assertSame($expected, $this->permissionNames($role), "role {$role} drifted");
        }

        // The two administrative roles are documented by size and by what they
        // deliberately lack, which is what a careless `->givePermissionTo()`
        // would break first.
        $admin = $this->permissionNames('admin');
        $this->assertCount(26, $admin);

        foreach (['users.impersonate', 'settings.manage', 'backup.manage'] as $withheld) {
            $this->assertNotContains($withheld, $admin);
        }

        $this->assertCount(29, $this->permissionNames('super-admin'));
    }

    public function testPressRoleReachesTheInstitutionalPagesModule(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        foreach (['/admin/about-pages', '/admin/legal-documents', '/admin/transparency-items'] as $uri) {
            $this->actingAs($editor)->get($uri)->assertOk();
        }
    }

    public function testAdvertisingRoleStillCannotReachTheInstitutionalPages(): void
    {
        $publicidad = User::factory()->create();
        $publicidad->assignRole('publicidad');

        $this->actingAs($publicidad)->get('/admin/about-pages')->assertForbidden();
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
