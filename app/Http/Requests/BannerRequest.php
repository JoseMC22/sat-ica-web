<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\SafeInput;
use Illuminate\Validation\Rule;

/**
 * Shared validation for the banner admin CRUD (S8) with strict input
 * sanitization (S3).
 *
 * `link_url` is the only value that leaves the site, so it is validated twice:
 * the scheme whitelist (http/https only) rejects `javascript:`, `data:` and
 * every other protocol, and SafeInput rejects the script/handler payloads.
 */
abstract class BannerRequest extends AdminPageRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'image'          => $this->imageRules(),
            'banner_zone_id' => ['nullable', 'integer', 'exists:banner_zones,id'],
            'title'          => ['required', 'string', 'min:3', 'max:200', new SafeInput],
            'alt_text'       => ['nullable', 'string', 'max:255', new SafeInput],
            'link_url'       => [
                'nullable',
                'string',
                'max:2048',
                'url:http,https',
                'regex:#^https?://[^\s<>"]+$#i',
                new SafeInput,
            ],
            'cta_label'    => ['nullable', 'string', 'max:40', new SafeInput],
            'is_clickable' => ['nullable', 'boolean'],
            'weight'       => ['nullable', 'integer', 'between:1,100'],
            'starts_at'    => ['nullable', 'date'],
            'ends_at'      => ['nullable', 'date'],
            'status'       => ['required', 'string', Rule::in(['draft', 'published', 'expired', 'archived'])],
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
            'title.required'        => 'El título es obligatorio.',
            'title.min'             => 'El título debe tener al menos 3 caracteres.',
            'link_url.url'          => 'El enlace debe ser una URL válida.',
            'link_url.regex'        => 'El enlace solo puede usar http o https.',
            'cta_label.max'         => 'El texto del enlace no puede superar los 40 caracteres.',
            'weight.between'        => 'El peso debe estar entre 1 y 100.',
            'status.in'             => 'El estado debe ser borrador, publicado, expirado o archivado.',
            'banner_zone_id.exists' => 'La zona seleccionada no existe.',
            'is_clickable.boolean'  => 'El valor de clicable no es válido.',
            'image.uploaded'        => 'La imagen no se pudo subir. Revisá el tamaño (máximo 5 MB) e intentá de nuevo.',
            'image.image'           => 'El archivo debe ser una imagen JPG, PNG o WebP.',
        ];
    }

    /**
     * Rules for the banner image.
     *
     * @return array<int, mixed>
     */
    protected function imageRules(): array
    {
        return ['nullable', 'file', 'max:' . (int) \config('image.max_size', 5120)];
    }
}
