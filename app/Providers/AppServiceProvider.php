<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Responses\LoginResponse as AppLoginResponse;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The Filament panel redirect contract is resolved from the container
        // on every successful sign-in; bind it to the app destination
        // (/admin/articles) instead of the dashboard.
        $this->app->bind(LoginResponse::class, AppLoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {}
}
