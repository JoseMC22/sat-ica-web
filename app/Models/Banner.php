<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Advertising banner / announcement (S8).
 *
 * Lifecycle (draft → published → expired → archived) is audited like every
 * other content record (S2) and guarded by soft deletes. The impression and
 * click columns are anonymized aggregates, updated with a single atomic
 * `increment()` and never linked to a visitor.
 */
#[Fillable([
    'banner_zone_id',
    'title',
    'alt_text',
    'link_url',
    'is_clickable',
    'image_path',
    'weight',
    'starts_at',
    'ends_at',
    'status',
])]
class Banner extends Model implements AuditableContract
{
    /** Immutable audit trail (S2) */
    use Auditable;

    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Banners that may be displayed right now.
     *
     * Published, inside the scheduling window and, when a zone is given,
     * assigned to that zone. `$now` is injectable so the scheduler and the
     * tests share one definition of "active".
     *
     * @param Builder<Banner> $query
     *
     * @return Builder<Banner>
     */
    public function scopeActive(Builder $query, ?\DateTimeInterface $now = null): Builder
    {
        $moment = $now ?? \now();

        return $query
            ->where('status', 'published')
            ->where(static function (Builder $query) use ($moment): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $moment);
            })
            ->where(static function (Builder $query) use ($moment): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $moment);
            });
    }

    /**
     * Zone this banner belongs to.
     *
     * @return BelongsTo<BannerZone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(BannerZone::class, 'banner_zone_id');
    }

    /**
     * Whether the banner may send a visitor to an external destination.
     */
    public function hasDestination(): bool
    {
        return $this->is_clickable && \is_string($this->link_url) && $this->link_url !== '';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_clickable' => 'boolean',
            'weight'       => 'integer',
            'impressions'  => 'integer',
            'clicks'       => 'integer',
            'starts_at'    => 'datetime',
            'ends_at'      => 'datetime',
        ];
    }
}
