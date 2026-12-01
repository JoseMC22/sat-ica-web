<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return \redirect()->route('filament.admin.auth.login');
        }

        $user       = Auth::user();
        $forceRoles = \config('two-factor-auth.force_for_roles', ['admin']);

        // Check if user has a role that requires 2FA
        if ($user->hasAnyRole($forceRoles)) {
            // 2FA not enabled - redirect to setup
            if (! $user->two_factor_enabled) {
                return \redirect()->route('two-factor.setup')
                    ->with('warning', 'Debe configurar la autenticación de dos factores (2FA) para acceder al panel de administración.');
            }

            // 2FA enabled but not verified in current session
            if (! $request->session()->has('2fa_verified')) {
                return \redirect()->route('two-factor.challenge');
            }
        }

        return $next($request);
    }
}
