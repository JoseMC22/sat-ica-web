<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! \config('app.csp_enabled', true)) {
            return $next($request);
        }

        $nonce = \base64_encode(\random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        $response = $next($request);

        $csp = $this->buildCSP($nonce, $request);

        // Set CSP header
        $response->headers->set('Content-Security-Policy', $csp);

        // Set Report-Only for monitoring
        if (\config('app.csp_report_only', false)) {
            $response->headers->set('Content-Security-Policy-Report-Only', $csp . '; report-uri ' . \config('app.csp_report_uri', '/csp-report'));
        }

        return $response;
    }

    private function buildCSP(string $nonce, Request $request): string
    {
        $isAdmin = $request->is('admin*') || $request->routeIs('filament*');
        $isApi   = $request->is('api*');

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic'",
            "style-src 'self' 'nonce-{$nonce}'",
            "img-src 'self' data: https:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
            "media-src 'self'",
            "manifest-src 'self'",
            "worker-src 'self' blob:",
            "frame-src 'none'",
        ];

        // Admin panel needs additional allowances for Filament/Alpine
        if ($isAdmin) {
            $directives = \array_merge($directives, [
                "script-src-elem 'self' 'nonce-{$nonce}' 'strict-dynamic'",
                "style-src-elem 'self' 'nonce-{$nonce}'",
            ]);
        }

        // API endpoints
        if ($isApi) {
            $directives = \array_merge($directives, [
                "connect-src 'self' https:",
            ]);
        }

        return \implode('; ', $directives);
    }
}
