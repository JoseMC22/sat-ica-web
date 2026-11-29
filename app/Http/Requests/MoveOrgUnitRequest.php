<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Move payload for the organizational chart (S9).
 *
 * Only the identifiers travel from the client; the destination constraints
 * (the target must exist, cannot be the unit itself) are checked here and the
 * descendant-cycle guard lives in App\Services\OrgChartService.
 */
class MoveOrgUnitRequest extends AdminFormRequest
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
            'id' => [
                'required',
                'integer',
                Rule::exists('org_units', 'id')->whereNull('deleted_at'),
            ],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('org_units', 'id')->whereNull('deleted_at'),
            ],
            'position' => ['nullable', 'integer', 'min:0', 'max:500'],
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
            'id.required'       => 'No se indicó la unidad que se desea mover.',
            'id.exists'         => 'La unidad organizacional no existe.',
            'id.integer'        => 'La unidad organizacional no es válida.',
            'parent_id.exists'  => 'La unidad padre seleccionada no existe.',
            'parent_id.integer' => 'La unidad padre seleccionada no es válida.',
            'position.integer'  => 'La posición enviada no es válida.',
            'position.min'      => 'La posición enviada no es válida.',
            'position.max'      => 'La posición enviada excede el máximo permitido.',
        ];
    }

    /**
     * Reject a self-referencing move before it reaches the service.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->parentId() === (int) $this->input('id')) {
                $validator->errors()->add('parent_id', 'Una unidad no puede depender de sí misma.');
            }
        });
    }

    /**
     * Parent id from the request, normalized to null for roots.
     */
    private function parentId(): ?int
    {
        $parentId = $this->input('parent_id');

        if ($parentId === null || $parentId === '') {
            return null;
        }

        return \is_numeric($parentId) ? (int) $parentId : null;
    }
}
