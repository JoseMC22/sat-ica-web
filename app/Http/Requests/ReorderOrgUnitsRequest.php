<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\OrgUnit;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Drag & drop reorder payload (S9).
 *
 * The client only sends the parent it reordered and the ids in their new
 * visual order. The rule set is deliberately narrow, and the after-hook
 * compares the payload against the children that the DATABASE reports for
 * that parent: a forged id (a unit of another branch) or a missing sibling is
 * a validation error, never a silent update.
 */
class ReorderOrgUnitsRequest extends AdminFormRequest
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
            'ids'   => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'distinct', 'min:1'],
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
            'parent_id.exists' => 'La unidad padre seleccionada no existe.',
            'ids.required'     => 'No se recibió ningún orden para guardar.',
            'ids.array'        => 'El orden enviado no es válido.',
            'ids.min'          => 'No se recibió ningún orden para guardar.',
            'ids.max'          => 'El orden enviado excede el máximo permitido.',
            'ids.*.integer'    => 'El orden enviado contiene identificadores no válidos.',
            'ids.*.distinct'   => 'El orden enviado contiene unidades repetidas.',
        ];
    }

    /**
     * Assert the ids are exactly the current children of the given parent.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $parentId = $this->parentId();

            $current = OrgUnit::query()
                ->where('parent_id', $parentId)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->sort()
                ->values()
                ->all();

            $requested = \array_map(static fn (mixed $id): int => (int) $id, (array) $this->input('ids', []));
            \sort($requested);

            if ($current !== $requested) {
                $validator->errors()->add(
                    'ids',
                    'El orden enviado solo puede contener las dependencias directas del padre indicado.',
                );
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
