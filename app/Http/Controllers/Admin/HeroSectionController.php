<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\HeroSectionRequest;
use App\Models\HeroSection;
use App\Services\SecureFileUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Editor of the home hero ("banner principal", S2).
 *
 * A single screen instead of a CRUD: the hero is one row and one editorial
 * decision, so there is nothing to list, publish or delete. The image goes
 * through App\Services\SecureFileUpload (real MIME + magic bytes + WebP
 * re-encoding) and every write is audited by the model (S2).
 */
class HeroSectionController extends Controller
{
    /**
     * Directory of the hero photographs inside the public disk.
     */
    private const UPLOAD_DIRECTORY = 'hero';

    public function __construct(private readonly SecureFileUpload $uploads) {}

    /**
     * Edition form with the stored copy and the current photograph.
     */
    public function edit(): View
    {
        return \view('admin.hero.edit', [
            'hero' => HeroSection::current(),
        ]);
    }

    /**
     * Update the hero.
     *
     * A rejected upload lands back on the form with its error: this is a
     * full-page form, never a JSON fragment (AdminPageRequest contract).
     */
    public function update(HeroSectionRequest $request): RedirectResponse
    {
        $hero = HeroSection::current();
        $data = $request->validated();

        unset($data['background_image']);

        if ($request->hasFile('background_image')) {
            try {
                $data['background_image_path'] = $this->storeImage($request->file('background_image'));
            } catch (\InvalidArgumentException $exception) {
                throw ValidationException::withMessages([
                    'background_image' => $exception->getMessage(),
                ]);
            }
        }

        $hero->update($data);

        return \redirect()
            ->route('admin.hero.edit')
            ->with('status', 'Banner principal actualizado correctamente.');
    }

    /**
     * Process the upload through the hardened image pipeline.
     */
    private function storeImage(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw new \InvalidArgumentException('Debe seleccionar una imagen.');
        }

        return $this->uploads->upload($file, 'public', self::UPLOAD_DIRECTORY);
    }
}
