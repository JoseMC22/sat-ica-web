<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\OrgUnit;
use App\Models\User;
use Tests\TestCase;

/**
 * Las cuatro pantallas del panel con chrome propio cargan el mismo entrypoint
 * del panel bajo el nonce del CSP (S2/S5).
 *
 * `admin/articles` (lista y editor), `admin/banners` y `admin/org-units` tienen
 * su propio documento porque necesitan JS: el arrastre del organigrama y la
 * previsualización de la imagen. Sin `resources/js/app.js` el organigrama se
 * dibuja pero no se puede arrastrar. Cargarlo no puede abrir un agujero en el
 * CSP: ningún `<script>` ejecutable queda sin `nonce`.
 *
 * Tracked in odd/tasks/pendientes-panel-editorial.md.
 *
 * @internal
 *
 * @small
 */
class AdminPanelEntrypointTest extends TestCase
{
    /**
     * S2/S5: el entrypoint está en las cuatro pantallas y ningún script
     * ejecutable escapa del nonce.
     */
    public function testEveryPanelScreenLoadsTheEntrypointUnderTheNonce(): void
    {
        $editor  = $this->editor();
        $article = Article::factory()->create(['user_id' => $editor->id]);

        OrgUnit::factory()->create();

        $screens = [
            '/admin/articles',
            '/admin/articles/' . $article->id . '/edit',
            '/admin/banners',
            '/admin/org-units',
        ];

        foreach ($screens as $uri) {
            $response = $this->actingAs($editor)->get($uri)->assertOk();
            $html     = (string) $response->getContent();

            $csp = (string) $response->headers->get('Content-Security-Policy');

            $this->assertStringContainsString("'nonce-", $csp, "el CSP de {$uri} no trae nonce");

            $this->assertMatchesRegularExpression(
                '~build/assets/app-[^"]+\.js~',
                $html,
                "la pantalla {$uri} no carga el entrypoint del panel",
            );

            $this->assertNoExecutableScriptWithoutANonce($html, $uri);
        }
    }

    /**
     * Ningún `<script>` que el navegador ejecute queda sin `nonce`. Los bloques
     * de datos (`application/json`) no son ejecutables y no lo necesitan.
     */
    private function assertNoExecutableScriptWithoutANonce(string $html, string $uri): void
    {
        \preg_match_all('~<script\b([^>]*)>~i', $html, $matches);

        $executable = 0;

        foreach ($matches[1] as $attributes) {
            if (\preg_match('~type\s*=\s*["\']application/(?:ld\+)?json["\']~i', $attributes) === 1) {
                continue;
            }

            $executable++;

            $this->assertMatchesRegularExpression(
                '~nonce\s*=\s*["\'][^"\']+["\']~',
                $attributes,
                "script ejecutable sin nonce en {$uri}: <script{$attributes}>",
            );
        }

        $this->assertGreaterThan(0, $executable, "{$uri} no carga ningún script ejecutable");
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        return $user;
    }
}
