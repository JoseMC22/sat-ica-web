<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Article / news item (S7).
 *
 * Soft deletes keep the publication history recoverable and every lifecycle
 * event (created, updated, deleted, restored) lands in the immutable audit
 * trail (S2).
 *
 * The cast attributes are declared here because casts() returns
 * array<string, string>, so static analysis cannot tell that `published_at`
 * is a Carbon instance when the publication window is checked in routes and
 * in the listing query.
 *
 * @property int           $id
 * @property int|null      $user_id
 * @property int|null      $category_id
 * @property string        $title
 * @property string        $slug
 * @property string|null   $excerpt
 * @property string        $content
 * @property string|null   $image_path
 * @property string        $status
 * @property Carbon|null   $published_at
 * @property Carbon|null   $created_at
 * @property Carbon|null   $updated_at
 * @property Carbon|null   $deleted_at
 * @property Category|null $category
 */
#[Fillable(['title', 'slug', 'excerpt', 'content', 'image_path', 'category_id', 'status', 'published_at'])]
class Article extends Model implements AuditableContract
{
    /** Immutable audit trail (S2) */
    use Auditable;

    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    use SoftDeletes;

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Public URL of the news photograph, or null when it has none.
     *
     * The card and the article header ask this instead of reading the column,
     * so a missing photo is a null URL and not an <img> pointing at an empty
     * path: without a photograph the portal keeps its decorative figure and
     * never shows a broken-image icon (S5).
     */
    public function imageUrl(): ?string
    {
        if (! \is_string($this->image_path) || $this->image_path === '') {
            return null;
        }

        return Storage::disk('public')->url($this->image_path);
    }

    /**
     * Add the content fingerprint to the audit record.
     *
     * The hash lets the integrity of the stored editorial content be verified
     * from the append-only audit trail alone (S2), without duplicating the full
     * content of every revision.
     */
    public function transformAudit(array $data): array
    {
        $content = $data['new_values']['content'] ?? $data['old_values']['content'] ?? null;

        if (\is_string($content)) {
            $data['new_values']['content_hash'] = \hash('sha256', $content);
        }

        return $data;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }
}
