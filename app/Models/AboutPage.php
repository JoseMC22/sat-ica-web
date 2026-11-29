<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AboutPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Institutional page of the "Quiénes Somos" module (S10).
 *
 * One row per canonical page (`mision`, `vision`, `valores`, `historia`) plus
 * the generic disclosure block published on /transparencia (`transparencia`).
 * The `key` is the contract with the public templates; `content` is the only
 * rich column and is purified on write by App\Rules\SafeInput(allowHtml: true).
 *
 * Soft deletes keep the institutional history recoverable and every lifecycle
 * event lands in the immutable audit trail (S2).
 */
#[Fillable(['key', 'title', 'content', 'excerpt', 'published'])]
class AboutPage extends Model implements AuditableContract
{
    /** Immutable audit trail (S2) */
    use Auditable;

    /** @use HasFactory<AboutPageFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Sections rendered on /quienes-somos, in page order (key => heading).
     *
     * Only these keys are rendered there; any other published page (the
     * transparency disclosure block, for instance) is used by its own route.
     *
     * @var array<string, string>
     */
    public const SECTIONS = [
        'mision'   => 'Misión',
        'vision'   => 'Visión',
        'valores'  => 'Valores',
        'historia' => 'Historia',
    ];

    /**
     * Key of the institutional disclosure block rendered on /transparencia.
     */
    public const TRANSPARENCY_KEY = 'transparencia';

    /**
     * Pages that may be rendered publicly.
     *
     * @param Builder<AboutPage> $query
     *
     * @return Builder<AboutPage>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published' => 'boolean',
        ];
    }
}
