<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Shared base for the "Quiénes Somos" admin requests (S10 / S3).
 *
 * Same discipline as the other admin modules: the caller must hold an editorial
 * role, every free-text value runs through App\Rules\SafeInput and only the rich
 * body fields opt into `allowHtml` (HTMLPurifier allowlist). Invalid input is
 * answered by App\Http\Requests\AdminFormRequest with 422 + field errors.
 */
abstract class AboutContentRequest extends AdminFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasAnyRole(['editor', 'admin']);
    }

    /**
     * Unique rule that ignores the record currently being edited.
     *
     * On the store route no model is bound, so the rule stays a plain unique
     * check; on the update route the bound model is excluded from the lookup.
     */
    protected function uniqueFor(string $table, string $column, string $parameter): Unique
    {
        $record = $this->route($parameter);

        return Rule::unique($table, $column)
            ->ignore($record instanceof Model ? $record->getKey() : null);
    }
}
