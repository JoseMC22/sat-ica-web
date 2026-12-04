<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\OrgUnit;
use App\Models\User;
use Tests\TestCase;

/**
 * The create/edit forms of the press area render inside the same panel shell as
 * the list screens: the stylesheet, the `satica-admin` surface and the module
 * bar. Without it the forms were bare HTML with no way back to their module.
 *
 * @internal
 *
 * @small
 */
class AdminFormShellTest extends TestCase
{
    public function testFormScreensRenderInsideThePanelShell(): void
    {
        $editor = $this->editor();

        $screens = [
            '/admin/banners/create',
            '/admin/banners/' . Banner::factory()->create()->id . '/edit',
            '/admin/org-units/create',
            '/admin/org-units/' . OrgUnit::factory()->create()->id . '/edit',
        ];

        foreach ($screens as $uri) {
            $response = $this->actingAs($editor)->get($uri)->assertOk();
            $html     = $response->getContent();

            $this->assertIsString($html);

            // Same surface as the list screens: the .satica-admin scope is what
            // the panel stylesheet hangs from.
            $this->assertStringContainsString('class="satica-admin"', $html, "no panel surface on {$uri}");

            // The panel stylesheet is linked, built by Vite.
            $this->assertMatchesRegularExpression('~build/assets/app-[^"]+\.css~', $html, "no panel stylesheet on {$uri}");

            // The module bar is there, so the form is not a dead end.
            $response->assertSee('topnav', false)
                ->assertSee(\route('admin.articles.index'), false)
                ->assertSee(\route('admin.banners.index'), false)
                ->assertSee(\route('admin.org-units.index'), false);
        }
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        return $user;
    }
}
