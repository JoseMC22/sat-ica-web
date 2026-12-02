<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Panel post-login destination.
 *
 * A successful sign-in lands the staff member directly on the news module
 * where they upload articles; an intended URL (e.g. a deep link they were
 * redirected from) still wins when present.
 */
class LoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        return \redirect()->intended(\route('admin.articles.index'));
    }
}
