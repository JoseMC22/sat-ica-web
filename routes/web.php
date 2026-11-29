<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BannerTrackingController;
use App\Http\Controllers\TwoFactor\TwoFactorChallengeController;
use App\Http\Controllers\TwoFactor\TwoFactorSetupController;
use App\Http\Middleware\AdvancedRateLimit;
use App\Services\BannerRotationService;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Spatie\Permission\Middleware\RoleMiddleware;

Route::get('/', static fn () => view('welcome', [
    // Weighted rotation (S8): the home zone renders whatever banner is active.
    'bannerPublicidad' => app(BannerRotationService::class)->selectForZone('header')->first(),
]))->name('home');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
|
| The login form itself is the Filament panel login screen; this endpoint owns
| the credential check and the `login:{email}` rate limiting policy.
|
*/
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

/*
|--------------------------------------------------------------------------
| Two factor authentication (S2)
|--------------------------------------------------------------------------
|
| Only the 2FA screens are reachable with a pending challenge; the admin panel
| itself is guarded by App\Http\Middleware\RequireTwoFactor.
|
*/
Route::middleware('auth')->group(static function (): void {
    Route::get('/two-factor/setup', [TwoFactorSetupController::class, 'show'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorSetupController::class, 'store'])->name('two-factor.enable');

    Route::get('/two-factor/challenge', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.verify');
});

/*
|--------------------------------------------------------------------------
| Admin panel - articles & media (S7)
|--------------------------------------------------------------------------
|
| Authenticated, per-user rate limited (S3) and restricted to the editorial
| roles. The 2FA requirement applies to the Filament panel only: editors reach
| this module with a single factor, by design of the approved role matrix.
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin'])])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');

        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    });

/*
|--------------------------------------------------------------------------
| Admin panel - advertising/banners (S8)
|--------------------------------------------------------------------------
|
| Same guards as the article module, with the `publicidad` role allowed to run
| the campaign workflow (S2 role matrix).
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin', 'publicidad'])])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
        Route::get('/banners/create', [BannerController::class, 'create'])->name('banners.create');
        Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
        Route::get('/banners/{banner}/edit', [BannerController::class, 'edit'])->name('banners.edit');
        Route::put('/banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');
    });

/*
|--------------------------------------------------------------------------
| Public banner tracking (S8) - anonymized
|--------------------------------------------------------------------------
|
| Public, unauthenticated endpoints because a visitor is anonymous by design.
| They only bump an aggregate counter: no per-visitor row and no log entry.
|
| The session/CSRF stack is removed on these two routes on purpose: the web
| group would otherwise answer the impression pixel and the click redirect
| with `XSRF-TOKEN`/session cookies, and the tracking contract is explicitly
| cookie-free. Route model binding (SubstituteBindings) stays in place.
*/
$trackingWithoutSession = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
];

Route::get('/banners/{banner}/img', [BannerTrackingController::class, 'impress'])
    ->withoutMiddleware($trackingWithoutSession)
    ->name('banners.impress');
Route::get('/banners/{banner}/click', [BannerTrackingController::class, 'click'])
    ->withoutMiddleware($trackingWithoutSession)
    ->middleware(AdvancedRateLimit::class . ':banner_click')
    ->name('banners.click');
