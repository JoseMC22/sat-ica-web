<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;

/**
 * CSS scoping contract for the button box rules.
 *
 * The sign-in artboard defines a full-width submit button (`.btn-primary`
 * with `width: 100%`). Leaving that rule unscoped made every other consumer
 * of `.btn-primary` inherit the full width: the admin news tray rendered its
 * "Aplicar" filter button 665px wide instead of the 74px the artboard shows.
 *
 * CSS layout has no deterministic runner in this stack, so the regression is
 * pinned here at the level that made the bug possible: the box rule itself.
 *
 * @internal
 *
 * @small
 */
class CssScopingTest extends TestCase
{
    public function testFullWidthButtonRuleStaysScopedToTheSigninPage(): void
    {
        $css = (string) \file_get_contents(\base_path('resources/css/app.css'));

        // A bare `.btn-primary { ... width: 100% ... }` rule leaks again.
        $this->assertDoesNotMatchRegularExpression(
            '/(?:^|})\s*\.btn-primary\s*\{[^}]*?width\s*:\s*100%/m',
            $css,
            'A bare .btn-primary rule must not declare width:100% — scope it (e.g. .satica-signin-body .btn-primary).',
        );

        $this->assertMatchesRegularExpression(
            '/\.satica-signin-body\s+\.btn-primary\s*\{[^}]*?width\s*:\s*100%/s',
            $css,
            'The sign-in page keeps its full-width submit button.',
        );
    }

    public function testSigninFormColumnWidthStaysScopedToTheSigninPage(): void
    {
        $css = (string) \file_get_contents(\base_path('resources/css/app.css'));

        // A bare `.form-card { max-width: 400px }` turns the admin form card
        // into a 400px column, which is how it was found after the shell went
        // in: the form screens rendered half-styled.
        $this->assertDoesNotMatchRegularExpression(
            '/(?:^|})\s*\.form-card\s*\{[^}]*?max-width\s*:/m',
            $css,
            'A bare .form-card rule must not declare max-width — scope it to .satica-signin-body.',
        );

        $this->assertMatchesRegularExpression(
            '/\.satica-signin-body\s+\.form-card\s*\{[^}]*?max-width\s*:\s*400px/s',
            $css,
            'The sign-in page keeps its 400px form column.',
        );

        // The admin form card is a full-width card of the panel section.
        $this->assertMatchesRegularExpression(
            '/\.satica-admin\s+\.form-card\s*\{/',
            $css,
            'The admin form screens need their own .form-card rule, scoped to the panel.',
        );
    }
}
