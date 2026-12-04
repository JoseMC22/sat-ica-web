<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Base class for the form requests behind a full admin page (create/edit).
 *
 * The fragment endpoints answer 422 + JSON so the client can swap an error
 * fragment; these, instead, must send the person back to the form with its
 * error bag. Landing on a raw JSON body after uploading a banner is not a
 * validation contract, it is a bug.
 *
 * JSON clients (tests using `postJson`, integrations) keep the 422 body of the
 * parent class.
 */
abstract class AdminPageRequest extends AdminFormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);

            return;
        }

        // The framework handler turns this into a redirect back with the error
        // bag for a browser request.
        throw new ValidationException($validator);
    }
}
