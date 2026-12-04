<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Controllers\Admin\ArticleController;
use App\Models\Article;
use App\Rules\SafeInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for updating an article (S3, S5).
 *
 * Two module rules live in ArticleController and are shared with the edit
 * screen so both sides never disagree:
 *  - authorship (S4) is decided in `authorize()`, before any field is
 *    validated, so an attempt from outside the press area is a 403 and stores
 *    nothing (`admin` and `editor` both manage any article, S10);
 *  - the slug freezes after the first publication (S3), so a locked article
 *    declares no rule for it and a submitted value is silently discarded.
 *
 * Unlike the HTMX-driven admin fragments of the other modules, this endpoint
 * answers a full page form: an invalid submission is a redirect back to the
 * editor carrying the error bag and the submitted input (S5), not a 422 JSON
 * body.
 *
 * The featured photograph (S5 of the news image round) follows the same rule as
 * the banners and the org chart: optional, bounded here and processed by
 * App\Services\SecureFileUpload, which re-encodes it to WebP. A rejected file
 * is reported on the `image` field so the editor comes back with the message.
 */
class UpdateArticleRequest extends FormRequest
{
    /**
     * Decide who may write before validating any field (S4, S10).
     */
    public function authorize(): bool
    {
        $article = $this->route('article');

        return $article instanceof Article
            && ArticleController::userCanEdit($this->user(), $article);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'title'        => ['required', 'string', 'min:3', 'max:200', new SafeInput],
            'excerpt'      => ['nullable', 'string', 'max:500', new SafeInput],
            'content'      => ['required', 'string', new SafeInput(allowHtml: true)],
            'category_id'  => ['nullable', 'integer', 'min:1'],
            'status'       => ['required', 'string', Rule::in(['draft', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            // Action bar / danger zone intents of the editor screen (S6).
            'save_as' => ['nullable', Rule::in(['draft'])],
            'archive' => ['nullable', 'boolean'],
            // Featured photograph (S5): a submitted file replaces the stored
            // one; omitting it keeps the current image untouched. The real MIME
            // and magic-byte checks live in App\Services\SecureFileUpload.
            'image' => ['nullable', 'file', 'max:' . (int) \config('image.max_size', 5120)],
        ];

        $article = $this->article();

        if (! $article instanceof Article || ! ArticleController::slugIsLocked($article)) {
            $rules['slug'] = [
                'required',
                'string',
                'max:200',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('articles', 'slug')->ignore($article?->getKey()),
            ];
        }

        return $rules;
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
            'title.max'           => 'El título no puede exceder 200 caracteres.',
            'slug.required'       => 'El slug es obligatorio.',
            'slug.regex'          => 'El slug solo admite minúsculas, números y guiones.',
            'slug.unique'         => 'Ya existe un artículo con ese slug.',
            'slug.max'            => 'El slug no puede exceder 200 caracteres.',
            'excerpt.max'         => 'El resumen no puede exceder 500 caracteres.',
            'content.required'    => 'El contenido es obligatorio.',
            'image.file'          => 'La imagen no es un archivo válido.',
            'image.max'           => 'La imagen no puede superar los 5 MB.',
            'status.in'           => 'El estado debe ser borrador, publicado o archivado.',
            'category_id.integer' => 'La categoría no es válida.',
            'published_at.date'   => 'La fecha de publicación no es válida.',
        ];
    }

    /**
     * The article being updated, resolved from the route binding.
     */
    private function article(): ?Article
    {
        $article = $this->route('article');

        return $article instanceof Article ? $article : null;
    }
}
