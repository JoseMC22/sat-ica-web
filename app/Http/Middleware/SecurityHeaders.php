<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $nonce = $request->attributes->get('csp_nonce');

        $headers = [
            // HSTS - Only on HTTPS
            'Strict-Transport-Security' => $request->secure()
                ? 'max-age=31536000; includeSubDomains; preload'
                : '',

            // X-Frame-Options
            'X-Frame-Options' => 'DENY',

            // X-Content-Type-Options
            'X-Content-Type-Options' => 'nosniff',

            // Referrer-Policy
            'Referrer-Policy' => 'strict-origin-when-cross-origin',

            // Permissions-Policy (Feature-Policy)
            'Permissions-Policy' => 'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=(), interest-cohort=()',

            // Cross-Origin policies
            'Cross-Origin-Opener-Policy'   => 'same-origin',
            'Cross-Origin-Embedder-Policy' => 'require-corp',
            'Cross-Origin-Resource-Policy' => 'same-origin',

            // Hide server info
            'Server'       => '',
            'X-Powered-By' => '',

            // Cache control
            'Cache-Control' => $request->is('admin*')
                ? 'no-store, no-cache, must-revalidate, max-age=0'
                : 'no-cache, must-revalidate',
            'Pragma'  => $request->is('admin*') ? 'no-cache' : '',
            'Expires' => $request->is('admin*') ? '0' : '',
        ];

        foreach ($headers as $name => $value) {
            if ($value !== '') {
                $response->headers->set($name, $value);
            } else {
                $response->headers->remove($name);
            }
        }

        return $response;
    }
}
