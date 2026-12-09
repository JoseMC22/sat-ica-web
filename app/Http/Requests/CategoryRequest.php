<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Controllers\Admin\CategoryController;
use App\Models\Category;
use App\Models\User;
use App\Rules\SafeInput;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validation of the categories screen of the news module (S3).
 *
 * Same discipline as the rest of the press area: every free-text value goes
 * through App\Rules\SafeInput and the messages are in Spanish.
 *
 * The slug is optional at creation and is generated from the name with
 * Str::slug when it is left empty. It is generated here, before validation, so
 * uniqueness is checked against the value that is actually stored: a generated
 * `prensa` collides with a stored `prensa` and comes back as a field error
 * instead of a database error. On edit the row being edited is ignored by the
 * unique rule, so saving without touching the slug never conflicts with itself.
 *
 * The slug is frozen as soon as a news article links to it (S5): the field is
 * rendered disabled, a browser sends nothing for it, and the stored value is
 * kept instead of regenerating a new one from the name. A submission that
 * carries a different value is refused with a message in Spanish and filed
 * under the `slug` field, never accepted in silence.
 */
class CategoryRequest extends AdminPageRequest
{
    /**
     * The screen is guarded by the `categories.manage` permission, not only by
     * the editorial roles: it is the permission the role matrix has granted to
     * the newsroom for exactly this tool.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('categories.manage');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $ignore   = $category instanceof Category ? (int) $category->getKey() : null;

        return [
            'name'        => ['required', 'string', 'min:3', 'max:100', new SafeInput],
            'slug'        => $this->slugRules($category, $ignore),
            'description' => ['nullable', 'string', 'max:500', new SafeInput],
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
            'name.required'   => 'El nombre de la categoría es obligatorio.',
            'name.min'        => 'El nombre de la categoría debe tener al menos 3 caracteres.',
            'name.max'        => 'El nombre de la categoría no puede exceder 100 caracteres.',
            'slug.required'   => 'El slug es obligatorio.',
            'slug.max'        => 'El slug no puede exceder 100 caracteres.',
            'slug.regex'      => 'El slug solo admite minúsculas, números y guiones.',
            'slug.unique'     => 'Ya existe una categoría con ese slug.',
            'description.max' => 'La descripción no puede exceder 500 caracteres.',
        ];
    }

    /**
     * Derive the slug from the name when it was left empty.
     *
     * A category with articles keeps the slug it already has: the disabled
     * field submits nothing, and deriving a new slug from the name would break
     * the links that are already in circulation without saying so. A submission
     * that does carry a different value is refused by the slug rules.
     */
    protected function prepareForValidation(): void
    {
        $slug = $this->input('slug');

        if (\is_string($slug) && \trim($slug) !== '') {
            return;
        }

        $category = $this->route('category');

        if ($category instanceof Category && CategoryController::slugIsLocked($category)) {
            $this->merge(['slug' => $category->slug]);

            return;
        }

        $name = $this->input('name');

        $this->merge(['slug' => \is_string($name) ? Str::slug($name) : '']);
    }

    /**
     * Rules for the slug.
     *
     * While no article links to it the slug is free (unique, never empty); once
     * an article uses it, the only accepted value is the stored one. The lock
     * lives in CategoryController::slugIsLocked(), the same value the form uses
     * to disable the field, so the screen and the server cannot disagree.
     *
     * @return array<int, mixed>
     */
    private function slugRules(mixed $category, ?int $ignore): array
    {
        $shape = ['string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'];

        if (! $category instanceof Category || ! CategoryController::slugIsLocked($category)) {
            return ['required', ...$shape, Rule::unique('categories', 'slug')->ignore($ignore)];
        }

        return [
            ...$shape,
            static function (string $attribute, mixed $value, \Closure $fail) use ($category): void {
                if ($value !== $category->slug) {
                    $fail('El slug no se puede cambiar: hay noticias que usan el enlace actual.');
                }
            },
        ];
    }
}
