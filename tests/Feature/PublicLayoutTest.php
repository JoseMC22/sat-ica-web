<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Public institutional frontend (T4 / S5).
 *
 * @internal
 *
 * @small
 */
class PublicLayoutTest extends TestCase
{
    public function testHomePageRendersSpanishInstitutionalLayout(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<html lang="es">', false);
        $response->assertSee('href="#contenido-principal"', false);
        $response->assertSee('class="skip-link"', false);
    }

    public function testBuiltAssetsAreNonceBoundAndNoInlineScriptIsEmitted(): void
    {
        $response = $this->get('/');

        $html = (string) $response->getContent();

        \preg_match("/script-src[^;]*'nonce-([^']+)'/", (string) $response->headers->get('Content-Security-Policy'), $matches);
        $nonce = $matches[1] ?? null;

        $this->assertIsString($nonce, 'The CSP response must carry a script-src nonce.');

        $this->assertMatchesRegularExpression(
            '/<script[^>]*\bsrc="[^"]*\/build\/assets\/app-[^"]+\.js"[^>]*\bnonce="' . \preg_quote($nonce, '/') . '"/',
            $html,
        );

        $this->assertStringNotContainsString('<script>', $html);
    }
}
