<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Public debt consultation (`/consulta-deudas`), from artboard
 * design/consulta-deudas/02-asistente-pasos.html (chosen direction B).
 *
 * The screen is the contract with the query API that is not connected yet, so
 * these checks cover what the citizen can already rely on: the entry sits next
 * to Noticias, the five debt types travel with their codes, the year range is
 * the agreed one, the arbitrios concept exists only for Arbitrios, and the last
 * step names the pending service instead of inventing an amount.
 *
 * @internal
 *
 * @small
 */
class PublicDeudasTest extends TestCase
{
    public function testTheConsultationIsAnnouncedNextToTheNews(): void
    {
        $html = (string) $this->get('/consulta-deudas')->assertOk()->getContent();

        $this->assertStringContainsString('Consulta de deudas', $html);

        // Menu order: the new entry sits between Noticias and Contacto. The
        // comparison happens inside the header nav, because the canonical link
        // in <head> already carries the consultation URL.
        \preg_match('~<nav id="nav-principal".*?</nav>~s', $html, $nav);

        $this->assertNotEmpty($nav, 'the main navigation is missing');

        $noticias = \strpos($nav[0], 'href="' . \route('noticias.index') . '"');
        $deudas   = \strpos($nav[0], 'href="' . \route('deudas.index') . '"');
        $contacto = \strpos($nav[0], '#contacto');

        $this->assertNotFalse($deudas, 'the consultation is not in the menu');
        $this->assertGreaterThan($noticias, $deudas, 'the consultation must come after Noticias');
        $this->assertGreaterThan($deudas, $contacto, 'the consultation must come before Contacto');
    }

    public function testTheFiveDebtTypesCarryTheirCodes(): void
    {
        $html = (string) $this->get('/consulta-deudas')->assertOk()->getContent();

        foreach ([
            'Predial'            => '02.01',
            'Arbitrios'          => '11.00',
            'Impuesto vehicular' => '25.00',
            'Papeleta'           => '12.85',
            'Alcabala'           => '38.00',
        ] as $nombre => $codigo) {
            $this->assertStringContainsString($nombre, $html, "missing type {$nombre}");
            $this->assertStringContainsString('value="' . $codigo . '"', $html, "missing code {$codigo}");
        }
    }

    public function testTheYearSelectGoesFromTheCurrentYearBackTo1998(): void
    {
        $html = (string) $this->get('/consulta-deudas')->assertOk()->getContent();

        \preg_match('~<select id="anio".*?</select>~s', $html, $select);

        $this->assertNotEmpty($select, 'the year select is missing');

        \preg_match_all('~<option[^>]*>(\d{4})</option>~', $select[0], $anios);

        $esperados = \range((int) \now()->year, 1998);

        $this->assertSame(
            \array_map('strval', $esperados),
            $anios[1],
            'the year list must start at the current year and end in 1998',
        );
    }

    public function testTheArbitriosConceptIsOnlyForArbitrios(): void
    {
        $html = (string) $this->get('/consulta-deudas')->assertOk()->getContent();

        // Present in the markup so the script can reveal it, hidden until the
        // citizen chooses Arbitrios (11.00).
        $this->assertStringContainsString('data-arbitrios hidden', $html, 'the arbitrios block must start hidden');
        $this->assertStringContainsString('data-tipo-arbitrios="11.00"', $html);

        foreach (['11.01' => 'Barrido de calles', '11.02' => 'Serenazgo', '11.03' => 'Colector de basura', '11.04' => 'Parques y jardín'] as $codigo => $nombre) {
            $this->assertStringContainsString('value="' . $codigo . '"', $html, "missing concept {$codigo}");
            $this->assertStringContainsString($nombre, $html, "missing concept name {$nombre}");
        }
    }

    /**
     * The first visit opens step 1 and the last step is empty: the real amounts
     * only arrive after asking the service, so nothing is invented on the page.
     */
    public function testTheLastStepIsEmptyUntilTheCitizenAsksTheService(): void
    {
        $html = (string) $this->get('/consulta-deudas')->assertOk()->getContent();

        $this->assertStringContainsString('Completá los datos del paso 2', $html);
        $this->assertStringNotContainsString('S/', $html, 'the screen must not invent an amount');
        $this->assertStringContainsString('data-step="3"', $html);
        $this->assertStringContainsString('data-step-activo="1"', $html);
        $this->assertStringContainsString('aria-current="step"', $html);
    }

    /**
     * Step 2 posts to the query endpoint (hidden behind a nonce CSP: the token
     * is the framework's own hidden field, never an inline script).
     */
    public function testTheFormPostsToTheQueryEndpoint(): void
    {
        $html = (string) $this->get('/consulta-deudas')->assertOk()->getContent();

        $this->assertStringContainsString('method="POST"', $html);
        $this->assertStringContainsString('action="' . \route('deudas.consultar') . '"', $html);
        $this->assertMatchesRegularExpression('~name="_token"~', $html);
    }
}
