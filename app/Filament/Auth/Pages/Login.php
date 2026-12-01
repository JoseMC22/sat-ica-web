<?php

declare(strict_types=1);

namespace App\Filament\Auth\Pages;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Panel sign-in (S3).
 *
 * The single sign-in entry point of the site lives at /admin. This page owns
 * both the rendering and the credential check:
 *
 * - Rendering: a complete Sign-in page from the artboard
 *   design/sat-ica-admin-signin/01-frontis-wall.html — the institutional
 *   brand wall (frontis photograph under the brand gradient, logo, copy) plus
 *   the sign-in card. No Filament chrome survives: the default
 *   `filament-panels::pages.simple` layout is replaced by the app's complete
 *   sign-in layout, so every class and every style block follow the artboard.
 * - Security: the `login:{email}` rate limiting policy of
 *   config/rate-limiter.php is applied on the credential check so a blocked
 *   attempt never reaches the password verification.
 *
 * Livewire still drives the form (the Locators live in the data attributes
 * emitted below), so validation errors and the multi-factor challenge state
 * keep working unchanged.
 */
class Login extends FilamentLogin
{
    /**
     * The sign-in body: the artboard markup, rendered inside the Livewire
     * component so wire:model / wire:submit bind to this page.
     */
    protected string $view = 'admin.signin-page';

    /**
     * Full-page shell: a plain HTML document that only provides <head>, the
     * nonce-bound stylesheet and the Livewire runtime around {{ $slot }}.
     */
    public function getLayout(): string
    {
        return 'admin.signin';
    }

    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        // Challenging the second factor is not another login attempt: the
        // password was already accepted; failures there count against the
        // dedicated 2FA limiter, not this one.
        if ($this->isSubmittingMultiFactorChallenge()) {
            return parent::authenticate();
        }

        $config = \config('rate-limiter.login');
        $config = \is_array($config) ? $config : [];

        $limit        = (int) ($config['limit'] ?? 5);
        $decaySeconds = ((int) ($config['decay'] ?? 1)) * 60;
        $email        = $this->data['email'] ?? '';

        $key = ($config['prefix'] ?? 'login') . ':' . \mb_strtolower(\trim(\is_string($email) ? $email : ''));

        // Throttle BEFORE verifying credentials: a blocked attempt must never
        // reach the password check.
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $retryAfter = RateLimiter::availableIn($key) ?: $decaySeconds;

            throw ValidationException::withMessages([
                'data.email' => ($config['message'] ?? 'Demasiados intentos de login. Intente en 1 minuto.')
                    . " ({$retryAfter}s)",
            ]);
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            RateLimiter::hit($key, $decaySeconds);

            throw $exception;
        }

        // A login response means credentials were accepted and the session is
        // fully established (no pending challenge): the per-email counter can
        // be dropped. A NULL return starts a multi-factor challenge, whose
        // failures have their own limiter.
        if ($response instanceof LoginResponse) {
            RateLimiter::clear($key);
        }

        return $response;
    }
}
