<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * @internal
 *
 * @small
 */
class SignInCspSafetyTest extends TestCase
{
    public function testLivewireCspSafeBuildIsUsed(): void
    {
        // The app ships a strict CSP without 'unsafe-eval'. Livewire's default
        // bundle compiles wire:* expressions with `new Function`, which the
        // browser blocks (EvalError). The CSP-safe build avoids eval entirely.
        $this->assertTrue(
            \config('livewire.csp_safe'),
            'livewire.csp_safe must stay true: the app CSP forbids unsafe-eval.',
        );
    }

    public function testSignInPageLoadsOnlyTheNonEvalLivewireBundle(): void
    {
        $html = (string) $this->get(\route('filament.admin.auth.login'))->assertOk()->getContent();

        $this->assertStringContainsString('-csp', $html, 'The CSP-safe Livewire asset must be the one served.');
        $this->assertStringNotContainsString('unsafe-eval', $html);
    }
}
