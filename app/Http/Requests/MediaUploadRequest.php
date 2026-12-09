<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\UploadedImage;

/**
 * Validation for a media upload (S7 image pipeline, S3 upload hardening).
 *
 * Structural rules only: the real MIME, extension, size and magic byte checks
 * are owned by App\Services\SecureFileUpload so both this endpoint and any
 * other caller share one hardened implementation. UploadedImage owns the
 * transfer and the weight, so a failed upload names its cause.
 */
class MediaUploadRequest extends AdminFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Both the missing file and the failed transfer are reported by
     * App\Rules\UploadedImage, so this endpoint declares no message of its own:
     * a `required` rule here would hide the cause of a failed transfer.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [new UploadedImage(requiredMessage: 'Debe seleccionar un archivo.')],
        ];
    }

    /**
     * Keep the file attribute in the payload when nothing was submitted.
     *
     * The rule that reports a missing or failed file cannot be `required`
     * (Laravel would answer with one generic sentence instead of the cause), so
     * the request makes sure the attribute is present for it to see.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->hasFile('file')) {
            $this->merge(['file' => null]);
        }
    }
}
