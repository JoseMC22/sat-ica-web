<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\SafeInput;
use App\Rules\UploadedImage;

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
            'background_image'    => ['nullable', new UploadedImage],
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
            // The photograph reports its own full sentences from
            // App\Rules\UploadedImage: a generic "failed to upload" line is
            // what hid the real cause.
        ];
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
