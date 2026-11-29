<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TransparencyItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Transparency portal item (S10, ley de acceso a la información).
 *
 * Published rows are listed as cards on /transparencia with their rich
 * description and, when present, a download link for the attached document.
 * The generic institutional disclosure block that heads that page is an
 * App\Models\AboutPage with the `transparencia` key, so both are editable from
 * the same admin module.
 */
#[Fillable(['title', 'slug', 'description', 'document_path', 'published', 'published_at'])]
class TransparencyItem extends Model implements AuditableContract
{
    /** Immutable audit trail (S2) */
    use Auditable;

    /** @use HasFactory<TransparencyItemFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Items that may be rendered publicly.
     *
     * @param Builder<TransparencyItem> $query
     *
     * @return Builder<TransparencyItem>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    /**
     * Public URL of the optional document.
     */
    public function documentUrl(): ?string
    {
        $path = $this->document_path;

        return \is_string($path) && $path !== ''
            ? Storage::disk('public')->url($path)
            : null;
    }

    /**
     * Human readable file type, derived from the stored extension.
     */
    public function documentTypeLabel(): string
    {
        $path      = $this->document_path;
        $extension = \is_string($path) && $path !== ''
            ? \strtolower(\pathinfo($path, PATHINFO_EXTENSION))
            : '';

        return match ($extension) {
            'pdf'         => 'PDF',
            'jpg', 'jpeg' => 'JPG',
            'png'         => 'PNG',
            'webp'        => 'WebP',
            default       => 'Documento',
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published'    => 'boolean',
            'published_at' => 'date',
        ];
    }
}
