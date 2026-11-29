<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MediaUploadRequest;
use App\Services\SecureFileUpload;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;

/**
 * Media uploads for the article editor (S7/S3).
 *
 * All the hardening (MIME whitelist, extension blacklist, size limit, magic
 * bytes, WebP re-encoding without metadata) lives in App\Services\SecureFileUpload;
 * a rejected file is reported back as a 422 field error with the exact reason.
 */
class MediaController extends Controller
{
    public function __construct(private readonly SecureFileUpload $uploads) {}

    /**
     * Store an uploaded image.
     */
    public function store(MediaUploadRequest $request): RedirectResponse
    {
        try {
            $path = $this->uploads->upload($request->file('file'));
        } catch (\InvalidArgumentException $e) {
            throw new HttpResponseException(
                \response()->json([
                    'message' => 'Los datos enviados no son válidos.',
                    'errors'  => ['file' => [$e->getMessage()]],
                ], 422),
            );
        }

        return \back()->with('status', "Archivo subido correctamente: {$path}");
    }
}
