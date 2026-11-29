<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\TwoFactor\TwoFactorChallengeController;
use App\Http\Controllers\TwoFactor\TwoFactorSetupController;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

Route::get('/', static fn () => view('welcome'))->name('home');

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
