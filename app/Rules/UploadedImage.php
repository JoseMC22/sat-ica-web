<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * One rule for every image upload of the panel (S1).
 *
 * Laravel intercepts any attribute carrying a file rule (`max` among them) as
 * soon as PHP reports a failed transfer, and answers with one generic "failed
 * to upload" sentence. That sentence blamed the size for an upload PHP could
 * not even write to disk — error 6, what `php artisan serve` produces on
 * Windows because the command strips TMP from the child process — and sent the
 * editor to shrink a 384 KB WebP that never arrived.
 *
 * This rule replaces `file` and `max:<kb>` for an image attribute, and on a
 * mandatory upload also `required`: Laravel adds the same generic failure for
 * any attribute carrying a file rule **or an implicit one**, so `required`
 * would hide the cause on the creation forms. A mandatory form therefore never
 * declares `required` here: it reports the missing image through
 * `$requiredMessage` and keeps the attribute present (see the
 * `prepareForValidation()` of those requests), where an optional form passes no
 * message and lets an absent image through.
 */
class UploadedImage implements ValidationRule
{
    /**
     * @param string|null $requiredMessage sentence for a submission without any
     *                                     image when the form needs one
     */
    public function __construct(private ?string $requiredMessage = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            if ($this->requiredMessage !== null) {
                $fail($this->requiredMessage);
            }

            return;
        }

        if (! $value instanceof UploadedFile) {
            $fail('La imagen no se pudo subir. Intentá de nuevo.');

            return;
        }

        $cause = self::transferCause($value->getError());

        if ($cause !== null) {
            $fail($cause);

            return;
        }

        $limitKb = self::limitKb();

        if ($limitKb > 0 && (int) $value->getSize() > $limitKb * 1024) {
            $fail('La imagen pesa ' . self::weight((int) $value->getSize()) . ' y el máximo es ' . self::limitLabel($limitKb) . '.');
        }
    }

    /**
     * Sentence for the error PHP reported, or null when the transfer arrived.
     *
     * PHP answers a failed upload with a code, never with a size: naming the
     * cause is what keeps the editor from shrinking a file that never landed.
     */
    private static function transferCause(int $error): ?string
    {
        return match ($error) {
            UPLOAD_ERR_OK                             => null,
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen supera el límite de subida del servidor (' . \ini_get('upload_max_filesize') . ').',
            UPLOAD_ERR_PARTIAL                        => 'La imagen llegó incompleta. Intentá de nuevo.',
            UPLOAD_ERR_NO_FILE                        => 'No se recibió ninguna imagen. Intentá de nuevo.',
            UPLOAD_ERR_NO_TMP_DIR                     => 'El servidor no tiene un directorio temporal escribible, así que la imagen no llegó (no es el tamaño). Avisá a quien administra el servidor.',
            UPLOAD_ERR_CANT_WRITE                     => 'El servidor no pudo escribir la imagen en disco. Avisá a quien administra el servidor.',
            UPLOAD_ERR_EXTENSION                      => 'Una extensión de PHP detuvo la subida de la imagen.',
            default                                   => 'La imagen no se pudo subir. Intentá de nuevo.',
        };
    }

    /**
     * Maximum upload size in kilobytes, the unit App\Services\SecureFileUpload
     * also enforces after this rule.
     */
    private static function limitKb(): int
    {
        return (int) \config('image.max_size', 5120);
    }

    /**
     * The limit as the editor reads it (whole megabytes when it is one).
     */
    private static function limitLabel(int $limitKb): string
    {
        return $limitKb % 1024 === 0
            ? ($limitKb / 1024) . ' MB'
            : $limitKb . ' KB';
    }

    /**
     * Weight of a file as the editor reads it (KB under one megabyte).
     */
    private static function weight(int $bytes): string
    {
        if ($bytes < 1024 * 1024) {
            return \max(1, (int) \round($bytes / 1024)) . ' KB';
        }

        return \number_format($bytes / (1024 * 1024), 1, ',', '.') . ' MB';
    }
}
