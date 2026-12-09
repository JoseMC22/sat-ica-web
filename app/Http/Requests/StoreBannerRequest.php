<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\UploadedImage;

/**
 * Validation for creating a banner (S8).
 *
 * The image is mandatory on creation: a banner without an image would occupy a
 * public zone without rendering anything.
 */
class StoreBannerRequest extends BannerRequest
{
    /**
     * Keep the image attribute in the payload when no file was submitted.
     *
     * The rule that reports a missing or failed image cannot be `required`
     * (Laravel would answer with one generic sentence instead of the cause), so
     * the request makes sure the attribute is present for it to see.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->hasFile('image')) {
            $this->merge(['image' => null]);
        }
    }

    /**
     * Rules for the banner image on creation.
     *
     * App\Rules\UploadedImage owns the transfer, the weight and the missing
     * image: `required` cannot stay on the attribute without hiding the cause.
     *
     * @return array<int, mixed>
     */
    protected function imageRules(): array
    {
        return [new UploadedImage(requiredMessage: 'La imagen del banner es obligatoria.')];
    }
}
