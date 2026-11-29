<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\LegalDocument;
use App\Rules\SafeInput;
use Illuminate\Validation\Rule;

/**
 * Validation for the institutional normativa (S10).
 *
 * The document is required when the norm is created and optional on update: a
 * submitted file replaces the current one, and omitting it keeps the stored
 * copy untouched. The extension shape is validated here; the content itself is
 * checked (MIME + magic bytes) by
 * App\Services\SecureFileUpload::uploadDocument().
 */
class LegalDocumentRequest extends AboutContentRequest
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
                $this->uniqueFor('legal_documents', 'slug', 'legalDocument'),
            ],
            'document_type' => ['required', 'string', Rule::in(\array_keys(LegalDocument::TYPE_LABELS))],
            'summary'       => ['nullable', 'string', 'max:1000', new SafeInput],
            'file'          => $this->fileRules(),
            'published'     => ['nullable', 'boolean'],
            'published_at'  => ['nullable', 'date'],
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
            'title.required'    => 'El título del documento es obligatorio.',
            'title.min'         => 'El título debe tener al menos 3 caracteres.',
            'title.max'         => 'El título no puede exceder 200 caracteres.',
            'slug.regex'        => 'El slug solo admite minúsculas, números y guiones.',
            'slug.unique'       => 'Ya existe un documento con ese slug.',
            'document_type.in'  => 'El tipo de documento debe ser ley, norma, resolución o directiva.',
            'summary.max'       => 'El resumen no puede exceder 1000 caracteres.',
            'file.required'     => 'Debe adjuntar el archivo del documento.',
            'file.file'         => 'El documento no es un archivo válido.',
            'file.max'          => 'El documento no puede superar los 5 MB.',
            'file.extensions'   => 'El documento debe ser un archivo PDF, JPG, PNG o WebP.',
            'published.boolean' => 'El valor de publicación no es válido.',
            'published_at.date' => 'La fecha de publicación no es válida.',
        ];
    }

    /**
     * Rules for the uploaded document.
     *
     * `extensions` checks the client extension only, which is enough here
     * because the accepted bytes (MIME and magic bytes) are verified again by
     * App\Services\SecureFileUpload::uploadDocument().
     *
     * @return array<int, mixed>
     */
    private function fileRules(): array
    {
        $rules = ['file', 'max:' . (int) \config('image.max_size', 5120), 'extensions:pdf,jpg,jpeg,png,webp'];

        if (! $this->route('legalDocument') instanceof LegalDocument) {
            $rules[] = 'required';
        }

        return $rules;
    }
}
