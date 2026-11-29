<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session login for the panel (Filament handles the UI, this endpoint owns the
 * credential check so the rate limiting policy of config/rate-limiter.php is
 * applied to the exact `login:{email}` key, S3).
 */
class LoginController extends Controller
{
    public function create(): RedirectResponse
    {
        return \redirect()->route('filament.admin.auth.login');
    }

    public function store(Request $request): RedirectResponse|Response
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $config       = \config('rate-limiter.login');
        $limit        = (int) ($config['limit'] ?? 5);
        $decaySeconds = ((int) ($config['decay'] ?? 1)) * 60;
        $key          = ($config['prefix'] ?? 'login') . ':' . $credentials['email'];

        // Throttle BEFORE verifying credentials: a blocked attempt must never
        // reach the password check.
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return $this->lockoutResponse($key, $config, $decaySeconds);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, $decaySeconds);

            throw ValidationException::withMessages([
                'email' => \__('auth.failed'),
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        return \redirect()->intended(\route('filament.admin.pages.dashboard'));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function lockoutResponse(string $key, array $config, int $decaySeconds): Response
    {
        $retryAfter = RateLimiter::availableIn($key) ?: $decaySeconds;

        return \response(
            $config['message'] ?? 'Demasiados intentos de login. Intente en 1 minuto.',
            429,
            ['Retry-After' => (string) $retryAfter],
        );
    }
}
