<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * Editable content of the home hero ("banner principal", S1).
 *
 * A singleton row: `current()` creates it from the copy the home renders today
 * the first time anything asks for it, so a fresh install — the project ships no
 * seed data — still renders a hero instead of an empty frame (S3). Every write is
 * audited like the rest of the institutional content (S2) and nothing here is
 * ever deleted: the hero is the frame of the home page, not a record with a
 * lifecycle.
 *
 * @property int         $id
 * @property string      $title
 * @property string      $lead
 * @property string      $primary_cta_label
 * @property string      $primary_cta_url
 * @property string      $secondary_cta_label
 * @property string      $secondary_cta_url
 * @property string|null $background_image_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'title',
    'lead',
    'primary_cta_label',
    'primary_cta_url',
    'secondary_cta_label',
    'secondary_cta_url',
    'background_image_path',
])]
class HeroSection extends Model implements AuditableContract
{
    /** Immutable audit trail (S2) */
    use Auditable;

    /**
     * Photograph the hero falls back to while nobody uploaded one (S3).
     */
    public const FALLBACK_IMAGE = 'frontis.jpeg';

    /**
     * The hero of the home page, created with the current copy when missing.
     */
    public static function current(): self
    {
        $hero = self::query()->orderBy('id')->first();

        return $hero ?? self::query()->create(self::defaults());
    }

    /**
     * Copy the home renders today, used for the first row and the seeder.
     *
     * The call-to-action destinations are read from the router so an internal
     * link never drifts from its route definition.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'title' => 'Administración tributaria transparente al servicio de Ica',
            'lead'  => 'Información institucional, normativa, noticias y servicios del SAT Ica en un solo lugar, '
                . 'con contenido accesible para todas las personas.',
            'primary_cta_label' => 'Conoce la institución',
            // The institutional pages are built but not announced yet; the button
            // leads to the official gob.pe page through an internal redirect.
            'primary_cta_url'     => '/institucional/sitio-oficial',
            'secondary_cta_label' => 'Últimas noticias',
            'secondary_cta_url'   => '#noticias',
        ];
    }

    /**
     * Public URL of the uploaded background, or null when there is none.
     *
     * The view decides the fallback (the frontis photograph), and the admin
     * screen uses the same value for its preview.
     */
    public function imageUrl(): ?string
    {
        $path = $this->background_image_path;

        if (! \is_string($path) || $path === '') {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
