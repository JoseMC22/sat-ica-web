<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LegalDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Legal document of the institutional normativa (S10).
 *
 * The public listing on /normativa groups the published rows by
 * `document_type`, so the whitelist lives here and both the FormRequest and
 * the template read it from one place.
 *
 * `file_path` is a storage key produced by
 * App\Services\SecureFileUpload::uploadDocument(): the document keeps its
 * original extension (pdf/jpg/jpeg/png/webp) because a PDF cannot be
 * re-encoded, and the path is trusted as a key, never rendered as free text.
 */
#[Fillable(['title', 'slug', 'document_type', 'summary', 'file_path', 'published', 'published_at'])]
class LegalDocument extends Model implements AuditableContract
{
    /** Immutable audit trail (S2) */
    use Auditable;

    /** @use HasFactory<LegalDocumentFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Accepted document types with their public group heading.
     *
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        'ley'        => 'Leyes',
        'norma'      => 'Normas',
        'resolucion' => 'Resoluciones',
        'directiva'  => 'Directivas',
    ];

    /**
     * Documents that may be rendered publicly.
     *
     * @param Builder<LegalDocument> $query
     *
     * @return Builder<LegalDocument>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    /**
     * Public URL of the optional document.
     */
    public function fileUrl(): ?string
    {
        $path = $this->file_path;

        return \is_string($path) && $path !== ''
            ? Storage::disk('public')->url($path)
            : null;
    }

    /**
     * Human readable file type, derived from the stored extension.
     *
     * The download link announces the format in Spanish ("archivo PDF") so a
     * screen-reader user knows what they are about to open.
     */
    public function fileTypeLabel(): string
    {
        return self::typeLabelFor($this->file_path);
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

    /**
     * File type label for a stored path.
     */
    private static function typeLabelFor(?string $path): string
    {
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
}
