<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BannerZoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Display zone for advertising banners (S8).
 *
 * The `key` is the stable contract between the admin panel and the public
 * templates: a Blade template asks for `header` and gets whatever banner the
 * weighted rotation picks for that zone.
 */
#[Fillable(['name', 'key', 'width', 'height'])]
class BannerZone extends Model
{
    /** @use HasFactory<BannerZoneFactory> */
    use HasFactory;

    /**
     * Banners assigned to this zone.
     *
     * @return HasMany<Banner, $this>
     */
    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width'  => 'integer',
            'height' => 'integer',
        ];
    }
}
