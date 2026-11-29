<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\TwoFactor\TwoFactorChallengeController;
use App\Http\Controllers\TwoFactor\TwoFactorSetupController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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
Route::middleware('auth')->group(function (): void {
    Route::get('/two-factor/setup', [TwoFactorSetupController::class, 'show'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorSetupController::class, 'store'])->name('two-factor.enable');

    Route::get('/two-factor/challenge', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.verify');
});
