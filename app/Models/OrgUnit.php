<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\OrgUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Organizational unit (S9).
 *
 * The hierarchy is a plain `parent_id` tree with a materialized path
 * (`1.4.7`, built from parent ids) and a `depth` that are kept in sync by
 * App\Services\OrgChartService. `path` and `depth` are derived data and can be
 * rebuilt from `parent_id` at any time.
 *
 * Soft deletes keep the institutional history recoverable and every lifecycle
 * event lands in the immutable audit trail (S2).
 */
#[Fillable([
    'parent_id',
    'name',
    'qualified_id',
    'head_title',
    'head_name',
    'photo_path',
    'email',
    'phone',
    'order',
    'depth',
    'path',
    'published',
])]
class OrgUnit extends Model implements AuditableContract
{
    /** Immutable audit trail (S2) */
    use Auditable;

    /** @use HasFactory<OrgUnitFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Units whose name may be rendered publicly.
     *
     * This is the per-unit gate only: an unpublished ancestor also hides its
     * whole subtree, and that check needs the materialized path, so it lives
     * in App\Services\OrgChartService::tree().
     *
     * @param Builder<OrgUnit> $query
     *
     * @return Builder<OrgUnit>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    /**
     * Direct children of this unit, in display order.
     *
     * @return HasMany<OrgUnit, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order')->orderBy('id');
    }

    /**
     * Parent unit (null for roots and for units whose parent was deleted).
     *
     * @return BelongsTo<OrgUnit, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Public URL of the optional photo.
     *
     * Photos only ever arrive through App\Services\SecureFileUpload (always
     * re-encoded WebP), so the stored path is trusted as a storage key and
     * never rendered as free text.
     */
    public function photoUrl(): ?string
    {
        return \is_string($this->photo_path) && $this->photo_path !== ''
            ? Storage::disk('public')->url($this->photo_path)
            : null;
    }

    /**
     * Ids of the ancestors encoded in the materialized path.
     *
     * @return array<int, int>
     */
    public function ancestorIds(): array
    {
        $path = \is_string($this->path) ? $this->path : '';

        if ($path === '') {
            return [];
        }

        $segments = \explode('.', $path);

        // The last segment is the unit itself.
        \array_pop($segments);

        return \array_map(static fn (string $id): int => (int) $id, $segments);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'order'     => 'integer',
            'depth'     => 'integer',
            'published' => 'boolean',
        ];
    }

    /**
     * Keep the derived hierarchy columns consistent on creation.
     *
     * The path embeds the new primary key, so it can only be completed once
     * the row exists. `saveQuietly()` avoids a second audit row: the creation
     * event already records the unit.
     */
    protected static function booted(): void
    {
        static::created(static function (self $unit): void {
            if (\is_string($unit->path) && $unit->path !== '') {
                return;
            }

            $parent = $unit->parent_id !== null
                ? self::query()->whereKey($unit->parent_id)->first()
                : null;

            $unit->forceFill([
                'path'  => $parent instanceof self ? $parent->path . '.' . $unit->getKey() : (string) $unit->getKey(),
                'depth' => $parent instanceof self ? $parent->depth + 1 : 0,
            ])->saveQuietly();
        });
    }
}
