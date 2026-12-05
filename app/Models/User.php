<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements Auditable, FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** RBAC (roles & permissions via Spatie) */
    use HasRoles;

    use Notifiable;

    /** Immutable audit trail */
    use \OwenIt\Auditing\Auditable;

    /**
     * RBAC gate for the admin panel (S2).
     *
     * Only users holding an administrative role may reach the panel at all;
     * the 2FA requirement for the sensitive roles is enforced afterwards by
     * App\Http\Middleware\RequireTwoFactor.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // `publicidad` is deliberately absent: since the banners module admits
        // only editor and admin (S2 of the banners round), holding that role no
        // longer opens any screen, and admitting it here only landed the user on
        // a 403. Accounts with it must be reassigned to editor or admin.
        return $this->hasAnyRole([
            'super-admin',
            'admin',
            'editor',
            'author',
        ]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }
}
