<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class AdvancedRateLimit
{
    public function handle(Request $request, Closure $next, string $limiter = 'default'): Response
    {
        $config = $this->getLimiterConfig($limiter);

        $key          = $this->resolveKey($request, $config);
        $maxAttempts  = $config['limit'] ?? 60;
        $decayMinutes = $config['decay'] ?? 1;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return $this->buildRateLimitResponse($key, $maxAttempts, $decayMinutes);
        }

        RateLimiter::hit($key, $decayMinutes);

        $response = $next($request);

        // Add rate limit headers
        $remaining = RateLimiter::remaining($key, $maxAttempts);
        $response->headers->add([
            'X-RateLimit-Limit'     => (string) $maxAttempts,
            'X-RateLimit-Remaining' => (string) $remaining,
            'X-RateLimit-Reset'     => (string) $this->decaySeconds($decayMinutes),
        ]);

        return $response;
    }

    private function decaySeconds(int $minutes): int
    {
        return $minutes * 60;
    }

    private function getLimiterConfig(string $limiter): array
    {
        return \config("rate-limiter.{$limiter}", [
            'limit'   => 60,
            'decay'   => 1,
            'message' => 'Too many requests. Please try again later.',
        ]);
    }

    private function resolveKey(Request $request, array $config): string
    {
        $prefix = $config['prefix'] ?? 'ratelimit';

        if ($request->user()) {
            return "{$prefix}:user:{$request->user()->id}";
        }

        // Use IP with forwarded header support
        $ip = $request->header('X-Forwarded-For') ?? $request->ip();
        $ip = \explode(',', $ip)[0]; // First IP in chain

        return "{$prefix}:ip:{$ip}";
    }

    private function buildRateLimitResponse(string $key, int $maxAttempts, int $decayMinutes): Response
    {
        $retryAfter = RateLimiter::availableIn($key);

        return \response()->json([
            'message'     => \config("rate-limiter.{$this->getLimiterName()}.message", 'Too many requests.'),
            'retry_after' => $retryAfter,
            'limit'       => $maxAttempts,
        ], 429)->withHeaders(['Retry-After' => (string) $retryAfter]);
    }

    private function getLimiterName(): string
    {
        // This would be set via middleware parameters
        return 'default';
    }
}
