<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\SafeInput;
use App\Rules\UploadedImage;
use Illuminate\Validation\Rule;

/**
 * Validation for creating an article (S7) with strict input sanitization (S3).
 */
class StoreArticleRequest extends AdminPageRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:200', new SafeInput],
            'slug'  => [
                'required',
                'string',
                'max:200',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('articles', 'slug'),
            ],
            'content' => ['required', 'string', new SafeInput(allowHtml: true)],
            'excerpt' => ['nullable', 'string', 'max:500', new SafeInput],
            // Categories live in their own module: only the shape of the
            // reference is validated, never the existence of the row.
            'category_id'  => ['nullable', 'integer', 'min:1'],
            'status'       => ['required', 'string', Rule::in(['draft', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            // The featured photograph is optional at creation and is processed
            // by App\Services\SecureFileUpload (real MIME, magic bytes, size
            // cap and WebP re-encoding); UploadedImage reports why a transfer
            // did not arrive or which weight the limit refused.
            'image' => ['nullable', new UploadedImage],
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
            'title.required'      => 'El título es obligatorio.',
            'title.min'           => 'El título debe tener al menos 3 caracteres.',
            'slug.regex'          => 'El slug solo admite minúsculas, números y guiones.',
            'slug.unique'         => 'Ya existe un artículo con ese slug.',
            'content.required'    => 'El contenido es obligatorio.',
            'status.in'           => 'El estado debe ser borrador, publicado o archivado.',
            'category_id.integer' => 'La categoría no es válida.',
        ];
    }
}
