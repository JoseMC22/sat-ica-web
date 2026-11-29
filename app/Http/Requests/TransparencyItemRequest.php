<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\TransparencyItem;
use App\Rules\SafeInput;

/**
 * Validation for the transparency portal items (S10).
 *
 * Same shape as the normativa documents: the downloadable file is required on
 * create and optional on update, and `description` is the only rich field
 * (purified HTML, S3).
 */
class TransparencyItemRequest extends AboutContentRequest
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
                $this->uniqueFor('transparency_items', 'slug', 'transparencyItem'),
            ],
            'description'  => ['nullable', 'string', 'max:20000', new SafeInput(allowHtml: true, maxLength: 20000)],
            'document'     => $this->documentRules(),
            'published'    => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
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
            'title.required'      => 'El título del documento es obligatorio.',
            'title.min'           => 'El título debe tener al menos 3 caracteres.',
            'title.max'           => 'El título no puede exceder 200 caracteres.',
            'slug.regex'          => 'El slug solo admite minúsculas, números y guiones.',
            'slug.unique'         => 'Ya existe un documento de transparencia con ese slug.',
            'description.max'     => 'La descripción no puede exceder 20000 caracteres.',
            'document.required'   => 'Debe adjuntar el archivo del documento.',
            'document.file'       => 'El documento no es un archivo válido.',
            'document.max'        => 'El documento no puede superar los 5 MB.',
            'document.extensions' => 'El documento debe ser un archivo PDF, JPG, PNG o WebP.',
            'published.boolean'   => 'El valor de publicación no es válido.',
            'published_at.date'   => 'La fecha de publicación no es válida.',
        ];
    }

    /**
     * Rules for the optional downloadable document.
     *
     * @return array<int, mixed>
     */
    private function documentRules(): array
    {
        $rules = ['file', 'max:' . (int) \config('image.max_size', 5120), 'extensions:pdf,jpg,jpeg,png,webp'];

        if (! $this->route('transparencyItem') instanceof TransparencyItem) {
            $rules[] = 'required';
        }

        return $rules;
    }
}
