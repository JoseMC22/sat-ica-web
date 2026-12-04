<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\SafeInput;
use Illuminate\Validation\Rule;

/**
 * Shared validation for the organizational chart admin CRUD (S9 / S3).
 *
 * Every free-text value (name, institutional identifiers, head titles, email
 * and phone) runs through App\Rules\SafeInput, so script payloads, event
 * handlers and `javascript:` URLs are rejected before they reach the database.
 * The DB keeps the raw accepted text; escaping happens at render time.
 */
abstract class OrgUnitRequest extends AdminPageRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasAnyRole(['editor', 'admin']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('org_units', 'id')->whereNull('deleted_at'),
            ],
            'name'         => ['required', 'string', 'min:3', 'max:200', new SafeInput],
            'qualified_id' => ['nullable', 'string', 'max:100', new SafeInput],
            'head_title'   => ['nullable', 'string', 'max:150', new SafeInput],
            'head_name'    => ['nullable', 'string', 'max:150', new SafeInput],
            'photo'        => $this->photoRules(),
            'email'        => ['nullable', 'string', 'email:rfc', 'max:254', new SafeInput],
            'phone'        => [
                'nullable',
                'string',
                'max:30',
                'regex:#^[0-9+()\-.\s]{6,30}$#',
                new SafeInput,
            ],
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
            'parent_id.exists'  => 'La unidad padre seleccionada no existe.',
            'parent_id.integer' => 'La unidad padre seleccionada no es válida.',
            'name.required'     => 'El nombre de la unidad es obligatorio.',
            'name.min'          => 'El nombre de la unidad debe tener al menos 3 caracteres.',
            'name.max'          => 'El nombre de la unidad no puede exceder 200 caracteres.',
            'qualified_id.max'  => 'El identificador institucional no puede exceder 100 caracteres.',
            'head_title.max'    => 'El cargo no puede exceder 150 caracteres.',
            'head_name.max'     => 'El nombre del responsable no puede exceder 150 caracteres.',
            'photo.file'        => 'La fotografía no es un archivo válido.',
            'photo.max'         => 'La fotografía es demasiado grande.',
            'email.email'       => 'El correo electrónico no es válido.',
            'email.max'         => 'El correo electrónico no puede exceder 254 caracteres.',
            'phone.regex'       => 'El teléfono solo puede contener números, espacios y los signos + ( ) - .',
            'phone.max'         => 'El teléfono no puede exceder 30 caracteres.',
            'published.boolean' => 'El valor de publicación no es válido.',
        ];
    }

    /**
     * Rules for the optional photo.
     *
     * The file is re-encoded through App\Services\SecureFileUpload, so the
     * stored extension is always `.webp`.
     *
     * @return array<int, mixed>
     */
    protected function photoRules(): array
    {
        return ['nullable', 'file', 'max:' . (int) \config('image.max_size', 5120)];
    }
}
