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
