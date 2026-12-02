<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel home (`GET /admin`) destination.
 *
 * The Filament panel of this project is intentionally bare: it only renders
 * the sign-in page, because the staff workspace lives in the app's own Blade
 * modules (/admin/articles, /admin/banners, ...). With no pages or resources
 * registered, Filament's RedirectToHomeController resolves its "home" through
 * an empty navigation manager and falls back to the panel path itself —
 * producing an infinite 302 loop on `/admin`.
 *
 * This middleware gives `/admin` a real destination: the news module. Guests
 * never reach it (Authenticate runs first and sends them to the sign-in page).
 */
class RedirectPanelHome
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('filament.admin.home') && $request->user() !== null) {
            return \redirect()->route('admin.articles.index');
        }

        return $next($request);
    }
}
