<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Validation for creating a banner (S8).
 *
 * The image is mandatory on creation: a banner without an image would occupy a
 * public zone without rendering anything.
 */
class StoreBannerRequest extends BannerRequest
{
    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'image.required' => 'La imagen del banner es obligatoria.',
            'image.file'     => 'La imagen del banner no es válida.',
            'image.max'      => 'La imagen del banner es demasiado grande.',
        ];
    }

    /**
     * Rules for the banner image on creation.
     *
     * @return array<int, mixed>
     */
    protected function imageRules(): array
    {
        return ['required', 'file', 'max:' . (int) \config('image.max_size', 5120)];
    }
}
