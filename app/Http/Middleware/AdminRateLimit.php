<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-user rate limiting for the admin panel (S3).
 *
 * The key is exactly `admin:{user_id}` and every panel request is recorded, so
 * the hit is counted even when a later middleware redirects the user (for
 * example to the 2FA challenge).
 */
class AdminRateLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $config = \config('rate-limiter.admin', [
            'limit'   => 30,
            'decay'   => 1,
            'message' => 'Demasiadas solicitudes al panel de administración.',
        ]);

        $limit        = (int) ($config['limit'] ?? 30);
        $decaySeconds = ((int) ($config['decay'] ?? 1)) * 60;
        $key          = ($config['prefix'] ?? 'admin') . ':' . $user->getAuthIdentifier();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return $this->lockoutResponse($key, $config, $decaySeconds);
        }

        RateLimiter::hit($key, $decaySeconds);

        $response = $next($request);

        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) RateLimiter::remaining($key, $limit));
        $response->headers->set('X-RateLimit-Reset', (string) RateLimiter::availableIn($key));

        return $response;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function lockoutResponse(string $key, array $config, int $decaySeconds): Response
    {
        $retryAfter = RateLimiter::availableIn($key) ?: $decaySeconds;

        return \response(
            $config['message'] ?? 'Demasiadas solicitudes al panel de administración.',
            429,
            ['Retry-After' => (string) $retryAfter],
        );
    }
}
