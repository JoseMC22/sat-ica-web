<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AboutPage;
use App\Models\Article;
use App\Models\LegalDocument;
use App\Models\OrgUnit;
use App\Models\TransparencyItem;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Artboard class parity for public pages (S1, S2, S3, S5).
 *
 * @internal
 *
 * @small
 */
class PublicArtboardParityTest extends TestCase
{
    public function testMainContainsNoInlineStyleOrScriptOnEveryPublicPage(): void
    {
        $this->seedContent();

        foreach (['/', '/quienes-somos', '/organigrama', '/normativa', '/transparencia', '/noticias', '/noticias/home-a', '/consulta-deudas'] as $uri) {
            $main = $this->main($uri);
            $this->assertStringNotContainsString('style="', $main, "inline style in <main> on {$uri}");
            $this->assertStringNotContainsString('<script', $main, "script in <main> on {$uri}");
            $this->assertStringNotContainsString('https://', $main, "external URL in <main> on {$uri}");
        }
    }

    public function testHomeUsesArtboardClasses(): void
    {
        $this->seedContent();

        $main = $this->main('/');
        foreach (['section class="hero', 'wrap hero-grid', 'hero-panel', 'sec-head', 'news-grid', 'news-card', 'class="fig"', 'class="body"', 'class="more"', 'class="tag"', 'contact-grid', 'contact-card', 'btn btn-secondary', 'btn btn-onDark'] as $class) {
            $this->assertStringContainsString($class, $main, "missing {$class} on /");
        }
    }

    public function testNewsIndexUsesArtboardClassesAndFirstPagePagination(): void
    {
        foreach (\range(1, 8) as $i) {
            Article::factory()->published()->create(['title' => 'N' . $i, 'slug' => 'n-' . $i, 'published_at' => \now()->subDays($i)]);
        }

        $main = $this->main('/noticias');
        foreach (['wrap pagehead', 'eyebrow', 'page-title', 'lead', 'newsgrid', 'newscard', 'class="fig"', 'class="body"', 'class="more"', 'class="tag"', 'class="pages"'] as $class) {
            $this->assertStringContainsString($class, $main, "missing {$class} on /noticias");
        }
        $this->assertSame(1, \substr_count($main, 'class="cur"'), '.cur must appear exactly once');
        $this->assertStringContainsString('<span aria-disabled="true">← Anterior</span>', $main);
        $this->assertStringNotContainsString('rel="prev"', $main);
    }

    public function testNewsDetailUsesArtboardClasses(): void
    {
        $this->seedContent();

        $main = $this->main('/noticias/home-a');
        foreach (['articlewrap', 'page-title', 'class="meta"', 'artfig', 'backline', 'class="related"', 'relcols', 'newscard'] as $class) {
            $this->assertStringContainsString($class, $main, "missing {$class} on detail");
        }
    }

    public function testAboutOrgNormativaAndTransparenciaUseArtboardClasses(): void
    {
        $this->seedContent();

        $about = $this->main('/quienes-somos');
        foreach (['pagehead', 'class="toc"', 'class="section"', 'class="team"', 'team-head', 'team-grid', 'class="member', 'avatar'] as $class) {
            $this->assertStringContainsString($class, $about, "missing {$class} on /quienes-somos");
        }

        $org = $this->main('/organigrama');
        foreach (['class="tree', 'class="unit', 'unit-avatar', 'class="role"', 'class="children"'] as $class) {
            $this->assertStringContainsString($class, $org, "missing {$class} on /organigrama");
        }
        $this->assertStringNotContainsString('<details', $org, 'org chart must not use <details>');

        $norm = $this->main('/normativa');
        foreach (['pagehead', 'filterbar', 'class="field', 'btnsec', 'listbg', 'group-head', 'group-title', 'doc-cols', 'class="doc', 'class="down'] as $class) {
            $this->assertStringContainsString($class, $norm, "missing {$class} on /normativa");
        }

        $trans = $this->main('/transparencia');
        foreach (['pagehead', 'max-w-[720px]', 'listbg', 'sec-head', 'doc-cols', 'class="doc', 'class="down'] as $class) {
            $this->assertStringContainsString($class, $trans, "missing {$class} on /transparencia");
        }
    }

    public function testLayoutShellStaysSingleHeaderAndFooter(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, \substr_count($html, '<header'), 'exactly one <header>');
        $this->assertSame(1, \substr_count($html, '</header>'));
        $this->assertSame(1, \substr_count($html, '<footer'));
        $this->assertSame(1, \substr_count($html, 'id="header-nav"'));
        $this->assertSame(1, \substr_count($html, 'id="nav-principal"'));
        $this->assertSame(1, \substr_count($html, 'id="contenido-principal"'));
        $this->assertStringContainsString('class="skip-link"', $html);
    }

    private function main(string $uri): string
    {
        $html = $this->get($uri)->assertOk()->getContent();
        \preg_match('~<main\b.*?</main>~s', $html, $m);

        $this->assertNotEmpty($m, "no <main> on {$uri}");

        return $m[0];
    }

    private function seedContent(): void
    {
        // Three published articles drive the home teasers, the index grid and
        // the detail page's related section.
        foreach (['home-a', 'home-b', 'home-c'] as $slug) {
            Article::factory()->published()->create(['slug' => $slug, 'published_at' => Carbon::now()->subDays(2)]);
        }

        AboutPage::factory()->published()->forSection('mision')->create([
            'title'   => 'Misión institucional',
            'content' => '<p>Recaudar tributos con transparencia.</p>',
        ]);

        AboutPage::factory()->published()->create([
            'key'     => AboutPage::TRANSPARENCY_KEY,
            'title'   => 'Portal de transparencia',
            'content' => '<p>Información pública de oficio de la institución.</p>',
        ]);

        $root = OrgUnit::factory()->published()->create([
            'name'       => 'Intendencia de Recaudación',
            'head_title' => 'Intendente de Recaudación',
            'head_name'  => 'Ana Quispe Ramos',
        ]);

        OrgUnit::factory()->published()->create([
            'name'       => 'Dependencia de Recaudación',
            'head_title' => 'Jefe de Dependencia',
            'head_name'  => 'Luis Campos Diaz',
            'parent_id'  => $root->id,
        ]);

        LegalDocument::factory()->published()->create([
            'title'         => 'Ley de transparencia y acceso a la información pública',
            'slug'          => 'ley-de-transparencia',
            'document_type' => 'ley',
            'file_path'     => 'legal-documents/ley-de-transparencia.pdf',
        ]);

        TransparencyItem::factory()->published()->create([
            'title'         => 'Presupuesto institucional 2026',
            'description'   => '<p>Ejecución presupuestal trimestral.</p>',
            'document_path' => 'transparency-items/presupuesto-2026.pdf',
        ]);
    }
}
