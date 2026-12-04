<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AboutPage;
use App\Models\Article;
use App\Models\LegalDocument;
use App\Models\TransparencyItem;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The institutional module (about pages, normativa, transparency) left the
 * admin panel: the press area keeps news, advertising and the org chart.
 *
 * The public institutional pages are NOT part of that module: they are served
 * by closures in routes/web.php that read the models directly, so they must
 * keep rendering the stored content.
 *
 * @internal
 *
 * @small
 */
class AdminInstitutionalModuleRemovedTest extends TestCase
{
    public function testModuleBarKeepsOnlyNewsAdvertisingAndOrgChart(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create(['user_id' => $editor->id]);

        $screens = [
            '/admin/articles',
            '/admin/articles/' . $article->id . '/edit',
            '/admin/banners',
            '/admin/org-units',
        ];

        foreach ($screens as $uri) {
            $this->actingAs($editor)
                ->get($uri)
                ->assertOk()
                ->assertSee(\route('admin.articles.index'), false)
                ->assertSee(\route('admin.banners.index'), false)
                ->assertSee(\route('admin.org-units.index'), false)
                ->assertDontSee('/admin/about-pages', false);
        }
    }

    public function testInstitutionalAdminRoutesAndScreensAreGone(): void
    {
        foreach (['admin.about-pages.index', 'admin.legal-documents.index', 'admin.transparency-items.index'] as $name) {
            $this->assertFalse(Route::has($name), "route {$name} must no longer exist");
        }

        // A removed route is not even a redirect for a guest: it simply is not
        // there, whatever the visitor holds.
        foreach (['/admin/about-pages', '/admin/legal-documents', '/admin/transparency-items'] as $uri) {
            $this->get($uri)->assertNotFound();
        }

        $actors = ['admin' => $this->admin(), 'editor' => $this->editor()];

        foreach (['/admin/about-pages', '/admin/legal-documents', '/admin/transparency-items'] as $uri) {
            foreach ($actors as $user) {
                $this->actingAs($user)->get($uri)->assertNotFound();
            }
        }
    }

    public function testPublicInstitutionalPagesKeepTheirStoredContent(): void
    {
        AboutPage::factory()->published()->forSection('mision')->create([
            'title'   => 'Misión institucional',
            'content' => '<p>Recaudar tributos con transparencia.</p>',
        ]);

        AboutPage::factory()->published()->create([
            'key'     => AboutPage::TRANSPARENCY_KEY,
            'title'   => 'Portal de transparencia',
            'content' => '<p>Información pública de oficio.</p>',
        ]);

        LegalDocument::factory()->published()->create([
            'title' => 'Ley de transparencia y acceso a la información pública',
            'slug'  => 'ley-de-transparencia',
        ]);

        TransparencyItem::factory()->published()->create([
            'title' => 'Presupuesto institucional 2026',
        ]);

        $this->get('/quienes-somos')->assertOk()->assertSee('Misión institucional');
        $this->get('/normativa')->assertOk()->assertSee('Ley de transparencia y acceso a la información pública');
        $this->get('/transparencia')->assertOk()->assertSee('Presupuesto institucional 2026');
    }

    public function testInstitutionalPermissionsAndTheirRoleAreGone(): void
    {
        $this->assertFalse(
            Permission::query()->whereIn('name', ['pages.view', 'pages.edit'])->exists(),
            'the pages.* permissions must no longer be seeded',
        );

        $this->assertFalse(
            Role::query()->where('name', 'transparencia')->exists(),
            'the transparencia role existed only for the removed module',
        );

        $editor = $this->editor();

        $this->assertFalse($editor->can('pages.view'));
        $this->assertFalse($editor->can('pages.edit'));

        // The removal must not touch the rest of the press matrix.
        foreach (['articles.view', 'articles.publish', 'banners.view', 'orgchart.manage'] as $kept) {
            $this->assertTrue($editor->can($kept), "editor must still hold {$kept}");
        }
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }
}
