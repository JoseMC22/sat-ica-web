<?php

declare(strict_types=1);

use App\Http\Middleware\AdminRateLimit;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\SecurityHeaders;
use App\Models\Audit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(static function (Middleware $middleware): void {
        // Global (all requests incl. Filament panel routes): security headers
        $middleware->append([
            ContentSecurityPolicy::class,
            SecurityHeaders::class,
        ]);

        // Audit resolvers need the real client IP / user agent behind the
        // reverse proxy of the shared hosting (S2 audit trail).
        $middleware->trustProxies(at: '*');

        // The dedicated /login route was removed: the only sign-in lives on
        // the Filament panel at /admin (route filament.admin.auth.login).
        // Laravel's Authenticate middleware falls back to the route name
        // 'login' when a guest hits a web route — point it at the panel.
        $middleware->redirectGuestsTo(
            static fn (Request $request) => route('filament.admin.auth.login'),
        );

        $middleware->alias([
            'admin.rate' => AdminRateLimit::class,
        ]);
    })
    ->withExceptions(static function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            static fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

/*
|--------------------------------------------------------------------------
| Immutable audit trail
|--------------------------------------------------------------------------
|
| The audit trail is append-only (S1/L3). Any attempt to change or delete an
| already persisted audit row is silently discarded, whichever audit model
| class is used to reach the row (App\Models\Audit, bound in config/audit.php,
| or a raw OwenIt\Auditing\Models\Audit instance).
|
*/
$app->booted(static function () use ($app): void {
    $events = $app->make('events');

    $auditModels = [
        Audit::class,
        OwenIt\Auditing\Models\Audit::class,
    ];

    foreach ($auditModels as $auditModel) {
        $abort = static fn ($model) => $model->exists ? false : null;

        $events->listen("eloquent.saving: {$auditModel}", $abort);
        $events->listen("eloquent.deleting: {$auditModel}", $abort);
    }
});

return $app;
