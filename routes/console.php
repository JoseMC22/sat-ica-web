<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Advertising lifecycle (S8)
|--------------------------------------------------------------------------
|
| Expires published banners whose window closed and archives the ones that have
| been expired for more than 30 days. See App\Console\Commands\ExpireBanners.
|
*/
Schedule::command('banners:expire')->daily();
