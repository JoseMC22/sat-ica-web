<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\SafeInput;
use Illuminate\Http\UploadedFile;

/**
 * Validation for the editable hero of the home page (S2, S4).
 *
 * The two destinations are the only values of this form that leave the page, so
 * they are validated twice: the regex accepts exactly what the view can render
 * (an absolute http/https URL, an internal path or an in-page anchor) and
 * SafeInput rejects the script payloads the regex alone would not catch.
 *
 * The background image is optional on purpose: submitting only texts keeps the
 * photograph already stored (S3).
 */
class HeroSectionRequest extends AdminPageRequest
{
    /**
     * Destination accepted by a call to action: http(s), an internal path or an
     * in-page anchor. No other scheme ever reaches the rendered page.
     */
    private const DESTINATION_PATTERN = '#^(?:https?://[^\s<>"]+|/[^\s<>"]*|\#[^\s<>"]*)$#i';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title'               => ['required', 'string', 'min:3', 'max:200', new SafeInput],
            'lead'                => ['required', 'string', 'min:10', 'max:500', new SafeInput],
            'primary_cta_label'   => ['required', 'string', 'min:2', 'max:60', new SafeInput],
            'primary_cta_url'     => $this->destinationRules(),
            'secondary_cta_label' => ['required', 'string', 'min:2', 'max:60', new SafeInput],
            'secondary_cta_url'   => $this->destinationRules(),
            'background_image'    => ['nullable', $this->uploadedImage()],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required'               => 'El título es obligatorio.',
            'title.min'                    => 'El título debe tener al menos 3 caracteres.',
            'lead.required'                => 'La bajada es obligatoria.',
            'lead.min'                     => 'La bajada debe tener al menos 10 caracteres.',
            'lead.max'                     => 'La bajada no puede exceder 500 caracteres.',
            'primary_cta_label.required'   => 'El texto del botón principal es obligatorio.',
            'primary_cta_url.required'     => 'El destino del botón principal es obligatorio.',
            'primary_cta_url.regex'        => 'El destino del botón principal debe ser una dirección http o https, una ruta del sitio (/...) o un ancla (#...).',
            'secondary_cta_label.required' => 'El texto del botón secundario es obligatorio.',
            'secondary_cta_url.required'   => 'El destino del botón secundario es obligatorio.',
            'secondary_cta_url.regex'      => 'El destino del botón secundario debe ser una dirección http o https, una ruta del sitio (/...) o un ancla (#...).',
            // The photograph reports its own full sentences from the rule below:
            // a generic "failed to upload" line is what hid the real cause.
        ];
    }

    /**
     * Verify the transfer and the weight of the photograph, naming what failed.
     *
     * Laravel intercepts any attribute carrying a file rule (`max` among them)
     * as soon as PHP reports a failed transfer, and answers with one generic
     * "failed to upload" sentence. That sentence blamed the size for an upload
     * PHP could not even write to disk — error 6, what `php artisan serve`
     * produces on Windows because the command strips TMP from the child
     * process — and sent the editor to shrink a 384 KB WebP that never arrived.
     * One rule owns both checks, so each cause keeps its own explanation.
     */
    private function uploadedImage(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (! $value instanceof UploadedFile) {
                $fail('La imagen no se pudo subir. Intentá de nuevo.');

                return;
            }

            $transfer = match ($value->getError()) {
                UPLOAD_ERR_OK                             => null,
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen supera el límite de subida del servidor (' . \ini_get('upload_max_filesize') . ').',
                UPLOAD_ERR_PARTIAL                        => 'La imagen llegó incompleta. Intentá de nuevo.',
                UPLOAD_ERR_NO_FILE                        => 'No se recibió ninguna imagen. Intentá de nuevo.',
                UPLOAD_ERR_NO_TMP_DIR                     => 'El servidor no tiene un directorio temporal escribible, así que la imagen no llegó (no es el tamaño). Avisá a quien administra el servidor.',
                UPLOAD_ERR_CANT_WRITE                     => 'El servidor no pudo escribir la imagen en disco. Avisá a quien administra el servidor.',
                UPLOAD_ERR_EXTENSION                      => 'Una extensión de PHP detuvo la subida de la imagen.',
                default                                   => 'La imagen no se pudo subir. Intentá de nuevo.',
            };

            if ($transfer !== null) {
                $fail($transfer);

                return;
            }

            $limit = self::maxSizeMb() * 1024 * 1024;

            if ($limit > 0 && $value->getSize() > $limit) {
                $fail('La imagen pesa ' . self::weight($value->getSize()) . ' y el máximo es ' . self::maxSizeMb() . ' MB.');
            }
        };
    }

    /**
     * Maximum upload size in megabytes, for the messages the editor reads.
     */
    private static function maxSizeMb(): int
    {
        return \max(1, (int) \round(((int) \config('image.max_size', 5120)) / 1024));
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

    /**
     * Rules shared by both call-to-action destinations.
     *
     * @return array<int, mixed>
     */
    private function destinationRules(): array
    {
        return [
            'required',
            'string',
            'max:2048',
            'regex:' . self::DESTINATION_PATTERN,
            new SafeInput,
        ];
    }
}
