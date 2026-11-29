<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\SafeInput;

/**
 * Validation for the institutional pages of the "Quiénes Somos" module (S10).
 *
 * `key` is the machine identifier the public templates look for, so it is
 * restricted to the same slug shape as the URL slugs of the other modules.
 * `content` is the only field allowed to carry HTML and it is purified by
 * HTMLPurifier before it is stored (S3).
 */
class AboutPageRequest extends AboutContentRequest
{
    /**
     * Maximum size of a rich body, in characters.
     */
    public const MAX_CONTENT = 20000;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'key' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $this->uniqueFor('about_pages', 'key', 'aboutPage'),
            ],
            'title'   => ['required', 'string', 'min:3', 'max:200', new SafeInput],
            'content' => [
                'nullable',
                'string',
                'max:' . self::MAX_CONTENT,
                new SafeInput(allowHtml: true, maxLength: self::MAX_CONTENT),
            ],
            'excerpt'   => ['nullable', 'string', 'max:500', new SafeInput],
            'published' => ['nullable', 'boolean'],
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
            'key.required'      => 'La clave de la página es obligatoria.',
            'key.regex'         => 'La clave solo admite minúsculas, números y guiones (por ejemplo: mision).',
            'key.unique'        => 'Ya existe una página con esa clave.',
            'key.max'           => 'La clave no puede exceder 50 caracteres.',
            'title.required'    => 'El título es obligatorio.',
            'title.min'         => 'El título debe tener al menos 3 caracteres.',
            'title.max'         => 'El título no puede exceder 200 caracteres.',
            'content.max'       => 'El contenido no puede exceder ' . self::MAX_CONTENT . ' caracteres.',
            'excerpt.max'       => 'El resumen no puede exceder 500 caracteres.',
            'published.boolean' => 'El valor de publicación no es válido.',
        ];
    }
}
