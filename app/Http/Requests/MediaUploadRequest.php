<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Validation for a media upload (S7 image pipeline, S3 upload hardening).
 *
 * Structural rules only: the real MIME, extension, size and magic byte checks
 * are owned by App\Services\SecureFileUpload so both this endpoint and any
 * other caller share one hardened implementation.
 */
class MediaUploadRequest extends AdminFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:' . (int) \config('image.max_size', 5120)],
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
            'file.required' => 'Debe seleccionar un archivo.',
            'file.file'     => 'El archivo no es válido.',
            'file.max'      => 'Archivo demasiado grande.',
        ];
    }
}
