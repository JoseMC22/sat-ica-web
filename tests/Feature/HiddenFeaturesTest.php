<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Features that are built but not announced yet.
 *
 * The institutional pages (quiénes somos, organigrama, normativa, transparencia)
 * and the org chart module of the panel are not decided yet, so nothing links to
 * them: no menu entry, no hero shortcut, no footer link and no module in the
 * press bar. They stay reachable by URL, so the decision can be taken later
 * without rebuilding anything.
 *
 * @internal
 *
 * @small
 */
class HiddenFeaturesTest extends TestCase
{
    /**
     * @var list<string>
     */
    private const UNDECIDED_ROUTES = ['about.public', 'organigrama.public', 'normativa.public', 'transparencia.public'];

    public function testThePublicMenuAnnouncesOnlyTheDecidedSections(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();

        foreach (self::UNDECIDED_ROUTES as $name) {
            $this->assertStringNotContainsString(
                'href="' . \route($name) . '"',
                $html,
                "the home must not link to {$name}",
            );
        }

        // What is decided stays.
        $this->assertStringContainsString('href="' . \route('noticias.index') . '"', $html);
        $this->assertStringContainsString('#contacto', $html);
    }

    /**
     * The second shortcut of the hero takes the citizen to the contact band of
     * the same page, like the menu entry does.
     */
    public function testTheHeroShortcutsLeadToNewsAndContact(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();

        $quick = $this->quickLinks($html);

        $this->assertStringContainsString('Noticias y comunicados oficiales', $quick);
        $this->assertStringContainsString('Contáctanos', $quick);
        $this->assertStringContainsString('href="#contacto"', $quick);
        $this->assertStringNotContainsString('Portal de transparencia', $html);
        $this->assertStringNotContainsString('Quiénes somos: misión, visión y valores', $html);
    }

    public function testTheFooterKeepsOnlyTheAdministrativeAccess(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('Normativa institucional', $html);
        $this->assertStringContainsString('Acceso administrativo', $html);
    }

    /**
     * Hidden is not removed: the pages still answer, so the institution can decide
     * to announce them later.
     */
    public function testTheHiddenPagesStillAnswerByUrl(): void
    {
        foreach (self::UNDECIDED_ROUTES as $name) {
            $this->get(\route($name))->assertOk();
        }
    }

    public function testTheInstitutionalSiteLinkRedirectsToGobPeInTheSameTab(): void
    {
        $this->get(\route('institutional.site'))
            ->assertRedirect('https://www.gob.pe/servicio-de-administracion-tributaria-de-ica-sat-ica');
    }

    /**
     * The markup of the hero shortcuts, so an anchor of the page is not confused
     * with the menu entry that carries the same destination.
     */
    private function quickLinks(string $html): string
    {
        \preg_match('~<div class="quick">.*?</div>~s', $html, $matches);

        $this->assertNotEmpty($matches, 'the hero has no shortcuts block');

        return $matches[0];
    }
}
