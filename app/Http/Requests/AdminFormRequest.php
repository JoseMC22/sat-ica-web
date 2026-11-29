<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Base class for the admin panel form requests (S3).
 *
 * The admin CRUD endpoints are driven by HTMX/Alpine fragments: an invalid
 * submission answers with `422` and the field errors in the response body so
 * the client can swap in the error fragment without a full page reload.
 */
abstract class AdminFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Answer invalid input with 422 + field errors instead of a redirect.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            \response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors'  => $validator->errors()->toArray(),
            ], 422),
        );
    }
}
