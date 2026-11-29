<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class SecureFileUpload
{
    /**
     * Document extensions mapped to the only MIME type that may carry them.
     *
     * Institutional documents keep their original extension: a PDF cannot be
     * re-encoded to WebP, so the extension/MIME pair is validated instead of
     * rewritten (normativa and transparencia, S10).
     *
     * @var array<string, string>
     */
    private const DOCUMENT_MIME_BY_EXTENSION = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    private array $allowedMimes = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    private array $allowedExtensions = [
        'jpg',
        'jpeg',
        'png',
        'webp',
    ];

    private int $maxSize = 5120; // KB (5MB)

    private int $maxDimension = 2500;

    private int $quality = 85;

    public function __construct()
    {
        $this->maxSize      = \config('image.max_size', 5120);
        $this->maxDimension = \config('image.max_dimension', 2500);
        $this->quality      = \config('image.quality', 85);
    }

    public function upload(UploadedFile $file, string $disk = 'public', string $directory = 'uploads'): string
    {
        // 1. Validate MIME type (real, not just extension)
        try {
            $mime = $file->getMimeType();
        } catch (\Throwable $mimeError) {
            // finfo/read failure on hostile or unreadable files: fall back to
            // the client-declared MIME and let the magic-bytes check decide.
            $mime = $file->getClientMimeType();
        }

        if ($mime === null || ! \in_array($mime, $this->allowedMimes, true)) {
            \Log::channel('security')->warning('Subida rechazada: MIME no permitido', [
                'mime'     => $mime,
                'filename' => $file->getClientOriginalName(),
                'ip'       => \request()->ip(),
                'user_id'  => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Tipo de archivo no permitido.');
        }

        // 2. Validate extension
        $extension = \strtolower($file->getClientOriginalExtension());
        if (! \in_array($extension, $this->allowedExtensions, true)) {
            \Log::channel('security')->warning('Subida rechazada: extensión no permitida', [
                'extension' => $extension,
                'filename'  => $file->getClientOriginalName(),
                'ip'        => \request()->ip(),
                'user_id'   => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Extensión no permitida.');
        }

        // 3. Validate size
        if ($file->getSize() > $this->maxSize * 1024) {
            \Log::channel('security')->warning('Subida rechazada: archivo demasiado grande', [
                'size_kb'  => \round($file->getSize() / 1024, 2),
                'max_kb'   => $this->maxSize,
                'filename' => $file->getClientOriginalName(),
                'ip'       => \request()->ip(),
                'user_id'  => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Archivo demasiado grande.');
        }

        // 4. Validate magic bytes (file signature)
        if (! $this->validateMagicBytes($file, $mime)) {
            \Log::channel('security')->warning('Subida rechazada: magic bytes inválidos', [
                'mime'     => $mime,
                'filename' => $file->getClientOriginalName(),
                'ip'       => \request()->ip(),
                'user_id'  => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Archivo corrupto o malicioso.');
        }

        // 5. Generate secure random filename (always .webp)
        $filename = Str::random(40) . '.webp';

        // 6. Process image: strip metadata, resize, convert to WebP
        try {
            $manager = new ImageManager(new Driver);
            $image   = $manager->decodePath($file->getPathname());

            // Strip EXIF/ICC/color-profile metadata
            $image->removeProfile();

            // Resize if exceeds max dimensions
            if ($image->width() > $this->maxDimension || $image->height() > $this->maxDimension) {
                $image->scaleDown(width: $this->maxDimension, height: $this->maxDimension);
            }

            // Convert to WebP with configured quality
            $webp = $image->encodeUsingMediaType('image/webp', quality: $this->quality);

            // Store
            $path = $directory . '/' . $filename;
            Storage::disk($disk)->put($path, (string) $webp);

            \Log::channel('security')->info('Archivo subido exitosamente', [
                'path'           => $path,
                'original_name'  => $file->getClientOriginalName(),
                'original_size'  => $file->getSize(),
                'processed_size' => Storage::disk($disk)->size($path),
                'dimensions'     => "{$image->width()}x{$image->height()}",
                'ip'             => \request()->ip(),
                'user_id'        => \auth()->id(),
            ]);

            return $path;
        } catch (\Throwable $e) {
            \Log::channel('security')->error('Error procesando imagen', [
                'error'    => $e->getMessage(),
                'filename' => $file->getClientOriginalName(),
                'ip'       => \request()->ip(),
                'user_id'  => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Error procesando la imagen.');
        }
    }

    /**
     * Store a document (PDF or image) without re-encoding it.
     *
     * Additive sibling of upload(): the image pipeline keeps its WebP
     * behaviour untouched, while institutional documents (normativa and
     * transparencia) must be served byte for byte. The security rails are the
     * same: extension whitelist paired with its MIME, real MIME check, size
     * cap, magic bytes, random filename and every rejection logged on the
     * security channel.
     *
     * @param string $disk      filesystem disk
     * @param string $directory storage subdirectory
     *
     * @throws \InvalidArgumentException when the document is rejected
     */
    public function uploadDocument(UploadedFile $file, string $disk = 'public', string $directory = 'documents'): string
    {
        $extension = \strtolower($file->getClientOriginalExtension());

        if (! \array_key_exists($extension, self::DOCUMENT_MIME_BY_EXTENSION)) {
            \Log::channel('security')->warning('Subida rechazada: extensión de documento no permitida', [
                'extension' => $extension,
                'filename'  => $file->getClientOriginalName(),
                'ip'        => \request()->ip(),
                'user_id'   => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Extensión no permitida.');
        }

        // 1. Real MIME type, with a fallback for unreadable files: the magic
        //    bytes below still decide.
        try {
            $mime = $file->getMimeType();
        } catch (\Throwable $mimeError) {
            $mime = $file->getClientMimeType();
        }

        if ($mime !== self::DOCUMENT_MIME_BY_EXTENSION[$extension]) {
            \Log::channel('security')->warning('Subida rechazada: MIME de documento no permitido', [
                'mime'      => $mime,
                'extension' => $extension,
                'filename'  => $file->getClientOriginalName(),
                'ip'        => \request()->ip(),
                'user_id'   => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Tipo de archivo no permitido.');
        }

        // 2. Same size cap as the image pipeline.
        if ($file->getSize() > $this->maxSize * 1024) {
            \Log::channel('security')->warning('Subida rechazada: documento demasiado grande', [
                'size_kb'  => \round($file->getSize() / 1024, 2),
                'max_kb'   => $this->maxSize,
                'filename' => $file->getClientOriginalName(),
                'ip'       => \request()->ip(),
                'user_id'  => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Archivo demasiado grande.');
        }

        // 3. Magic bytes: the bytes must be the format they claim to be.
        if (! $this->validateDocumentMagicBytes($file, $mime)) {
            \Log::channel('security')->warning('Subida rechazada: magic bytes de documento inválidos', [
                'mime'     => $mime,
                'filename' => $file->getClientOriginalName(),
                'ip'       => \request()->ip(),
                'user_id'  => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Archivo corrupto o malicioso.');
        }

        // 4. Random filename, original extension: no client value is trusted.
        $path = \trim($directory, '/') . '/' . Str::random(40) . '.' . $extension;

        $contents = \file_get_contents($file->getPathname());

        if ($contents === false) {
            throw new \InvalidArgumentException('Archivo corrupto o malicioso.');
        }

        try {
            Storage::disk($disk)->put($path, $contents);
        } catch (\Throwable $e) {
            \Log::channel('security')->error('Error guardando documento', [
                'error'    => $e->getMessage(),
                'filename' => $file->getClientOriginalName(),
                'ip'       => \request()->ip(),
                'user_id'  => \auth()->id(),
            ]);
            throw new \InvalidArgumentException('Error guardando el documento.');
        }

        \Log::channel('security')->info('Documento subido exitosamente', [
            'path'          => $path,
            'original_name' => $file->getClientOriginalName(),
            'original_size' => $file->getSize(),
            'mime'          => $mime,
            'ip'            => \request()->ip(),
            'user_id'       => \auth()->id(),
        ]);

        return $path;
    }

    public function delete(string $path, string $disk = 'public'): bool
    {
        if (Storage::disk($disk)->exists($path)) {
            $deleted = Storage::disk($disk)->delete($path);

            \Log::channel('security')->info('Archivo eliminado', [
                'path'    => $path,
                'ip'      => \request()->ip(),
                'user_id' => \auth()->id(),
            ]);

            return $deleted;
        }

        return false;
    }

    /**
     * Check a document signature against its declared MIME type.
     *
     * PDFs add `%PDF-` to the same table the image pipeline uses. The header is
     * read without a minimum length requirement, so a truncated file is simply
     * rejected instead of throwing.
     */
    private function validateDocumentMagicBytes(UploadedFile $file, string $mime): bool
    {
        $signatures = [
            'application/pdf' => [
                [0x25, 0x50, 0x44, 0x46, 0x2D], // %PDF-
            ],
            'image/jpeg' => [
                [0xFF, 0xD8, 0xFF],
            ],
            'image/png' => [
                [0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A],
            ],
            'image/webp' => [
                [0x52, 0x49, 0x46, 0x46, null, null, null, null, 0x57, 0x45, 0x42, 0x50], // RIFF....WEBP
            ],
        ];

        $handle = \fopen($file->getPathname(), 'rb');

        if ($handle === false) {
            return false;
        }

        $header = \fread($handle, 16);
        \fclose($handle);

        if ($header === false) {
            return false;
        }

        foreach ($signatures[$mime] ?? [] as $signature) {
            $matches = true;

            foreach ($signature as $offset => $byte) {
                if ($byte !== null && \ord($header[$offset] ?? '') !== $byte) {
                    $matches = false;

                    break;
                }
            }

            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function validateMagicBytes(UploadedFile $file, string $mime): bool
    {
        $handle = \fopen($file->getPathname(), 'rb');
        if (! $handle) {
            return false;
        }

        $header = \fread($handle, 16);
        \fclose($handle);

        if ($header === false || \strlen($header) < 12) {
            return false;
        }

        // Check signatures based on MIME
        $signatures = [
            'image/jpeg' => [
                [0xFF, 0xD8, 0xFF],
            ],
            'image/png' => [
                [0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A],
            ],
            'image/webp' => [
                [0x52, 0x49, 0x46, 0x46, null, null, null, null, 0x57, 0x45, 0x42, 0x50], // RIFF....WEBP
            ],
        ];

        $expectedSigs = $signatures[$mime] ?? [];

        foreach ($expectedSigs as $sig) {
            $match = true;
            for ($i = 0; $i < \count($sig); $i++) {
                if ($sig[$i] !== null && (\ord($header[$i] ?? '') !== $sig[$i])) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                return true;
            }
        }

        return false;
    }
}
