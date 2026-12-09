<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BannerZone;
use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * One shared upload rule reports the real cause of a failed image transfer in
 * every form of the panel (S1).
 *
 * PHP answers a failed transfer with an error code, not with a size. Reporting
 * all of them as "the file is too big" is what sent the editor to shrink a
 * 384 KB WebP that never arrived: `php artisan serve` on Windows strips TMP
 * from the child process, so every upload lands as error 6 (no temp directory).
 * The banner and the news forms answer through App\Rules\UploadedImage, and the
 * weight check names the real size and the configured maximum.
 *
 * Tracked in odd/tasks/pendientes-panel-editorial.md.
 *
 * @internal
 *
 * @small
 */
class ImageUploadMessagesTest extends TestCase
{
    /**
     * @var array<int, string>
     */
    private array $tempFiles = [];

    /**
     * S1: the banner form names the missing temp directory instead of the size.
     */
    public function testTheBannerFormExplainsAMissingTempDirectoryByItsCause(): void
    {
        $this->actingAs($this->editor())
            ->from('/admin/banners/create')
            ->post('/admin/banners', [
                'title'  => 'Campaña con imagen que no llegó',
                'status' => 'draft',
                'image'  => $this->failedUpload('banner.webp'),
            ])
            ->assertRedirect('/admin/banners/create')
            ->assertSessionHasErrors([
                'image' => 'El servidor no tiene un directorio temporal escribible, así que la imagen no llegó (no es el tamaño). Avisá a quien administra el servidor.',
            ]);

        $this->assertDatabaseMissing('banners', ['title' => 'Campaña con imagen que no llegó']);
    }

    /**
     * S1: the news form answers with the same sentence, from the same rule.
     */
    public function testTheNewsFormExplainsAMissingTempDirectoryByItsCause(): void
    {
        $this->actingAs($this->editor())
            ->from('/admin/articles')
            ->post('/admin/articles', [
                'title'   => 'Aviso con imagen que no llegó',
                'slug'    => 'aviso-con-imagen-que-no-llego',
                'content' => '<p>Contenido del aviso.</p>',
                'status'  => 'draft',
                'image'   => $this->failedUpload('aviso.webp'),
            ])
            ->assertRedirect('/admin/articles')
            ->assertSessionHasErrors([
                'image' => 'El servidor no tiene un directorio temporal escribible, así que la imagen no llegó (no es el tamaño). Avisá a quien administra el servidor.',
            ]);

        $this->assertDatabaseMissing('articles', ['slug' => 'aviso-con-imagen-que-no-llego']);
    }

    /**
     * S1: the organizational chart names the missing temp directory too, on the
     * `photo` field of a unit.
     */
    public function testTheOrgChartFormExplainsAMissingTempDirectoryByItsCause(): void
    {
        $this->actingAs($this->editor())
            ->from('/admin/org-units/create')
            ->post('/admin/org-units', [
                'name'  => 'Unidad con foto que no llegó',
                'photo' => $this->failedUpload('responsable.webp'),
            ])
            ->assertRedirect('/admin/org-units/create')
            ->assertSessionHasErrors([
                'photo' => 'El servidor no tiene un directorio temporal escribible, así que la imagen no llegó (no es el tamaño). Avisá a quien administra el servidor.',
            ]);

        $this->assertDatabaseMissing('org_units', ['name' => 'Unidad con foto que no llegó']);
    }

    /**
     * PRESERVE: a valid portrait keeps the path that already worked.
     */
    public function testAValidOrgUnitPhotoStillPasses(): void
    {
        Storage::fake('public');

        $this->actingAs($this->editor())
            ->post('/admin/org-units', [
                'name'  => 'Unidad con retrato',
                'photo' => UploadedFile::fake()->image('responsable.jpg', 480, 480),
            ])
            ->assertRedirect('/admin/org-units')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $unit = OrgUnit::query()->where('name', 'Unidad con retrato')->firstOrFail();

        $this->assertStringEndsWith('.webp', (string) $unit->photo_path);
        Storage::disk('public')->assertExists((string) $unit->photo_path);
    }

    /**
     * S1: an oversized image is refused naming its real weight and the limit,
     * not a bare number of kilobytes.
     */
    public function testAnOversizedBannerImageIsRefusedWithItsRealWeight(): void
    {
        $this->actingAs($this->editor())
            ->from('/admin/banners/create')
            ->post('/admin/banners', [
                'title'  => 'Campaña con imagen enorme',
                'status' => 'draft',
                'image'  => UploadedFile::fake()->image('enorme.webp')->size(6000),
            ])
            ->assertRedirect('/admin/banners/create')
            ->assertSessionHasErrors([
                'image' => 'La imagen pesa 5,9 MB y el máximo es 5 MB.',
            ]);

        $this->assertDatabaseMissing('banners', ['title' => 'Campaña con imagen enorme']);
    }

    /**
     * PRESERVE: a banner cannot be created without an image, and the refusal
     * keeps the sentence the form already used.
     */
    public function testABannerWithoutAnImageIsStillRefused(): void
    {
        $this->actingAs($this->editor())
            ->from('/admin/banners/create')
            ->post('/admin/banners', [
                'title'  => 'Campaña sin imagen',
                'status' => 'draft',
            ])
            ->assertRedirect('/admin/banners/create')
            ->assertSessionHasErrors([
                'image' => 'La imagen del banner es obligatoria.',
            ]);

        $this->assertDatabaseMissing('banners', ['title' => 'Campaña sin imagen']);
    }

    /**
     * S1/S5: la obligatoriedad de la imagen la sostiene `prepareForValidation()`
     * de cada request, no un `required` sobre el archivo (que reemplazaría la
     * frase propia por el mensaje genérico de Laravel). Se fija por JSON, sobre
     * los dos endpoints que comparten la regla de subida.
     */
    public function testTheMissingImageIsRefusedWithItsOwnSentenceOnBothEndpoints(): void
    {
        $this->actingAs($this->editor())
            ->postJson('/admin/banners', ['title' => 'Sin imagen', 'status' => 'draft'])
            ->assertStatus(422)
            ->assertJsonPath('errors.image', ['La imagen del banner es obligatoria.']);

        $this->actingAs($this->editor())
            ->postJson('/admin/media', [])
            ->assertStatus(422)
            ->assertJsonPath('errors.file', ['Debe seleccionar un archivo.']);

        $this->assertDatabaseMissing('banners', ['title' => 'Sin imagen']);
    }

    /**
     * PRESERVE: a media upload without a file keeps its own refusal.
     */
    public function testAMediaUploadWithoutAFileIsStillRefused(): void
    {
        $this->actingAs($this->editor())
            ->postJson('/admin/media', [])
            ->assertStatus(422)
            ->assertJsonPath('errors.file', ['Debe seleccionar un archivo.']);
    }

    /**
     * PRESERVE: a valid image keeps taking the paths that already worked — the
     * creation form stores the WebP and the edit form replaces it.
     */
    public function testAValidBannerImageStillPassesOnCreateAndEdit(): void
    {
        Storage::fake('public');

        $zone = BannerZone::factory()->create(['name' => 'Home · hero']);

        $this->actingAs($this->editor())
            ->post('/admin/banners', [
                'title'          => 'Campaña con imagen válida',
                'status'         => 'draft',
                'banner_zone_id' => $zone->id,
                'image'          => UploadedFile::fake()->image('valida.jpg', 1280, 320),
            ])
            ->assertRedirect('/admin/banners')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $banner = Banner::query()->where('title', 'Campaña con imagen válida')->firstOrFail();

        $this->assertStringEndsWith('.webp', (string) $banner->image_path);
        Storage::disk('public')->assertExists((string) $banner->image_path);

        $original = $banner->image_path;

        $this->actingAs($this->editor())
            ->put('/admin/banners/' . $banner->getKey(), [
                'title'  => 'Campaña con imagen válida',
                'status' => 'draft',
                'image'  => UploadedFile::fake()->image('reemplazo.png', 1280, 320),
            ])
            ->assertRedirect('/admin/banners')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $replaced = (string) $banner->fresh()?->image_path;

        $this->assertNotSame($original, $replaced);
        Storage::disk('public')->assertExists($replaced);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (\is_file($path)) {
                \unlink($path);
            }
        }

        parent::tearDown();
    }

    /**
     * An upload PHP never completed, built the way PHP reports it.
     */
    private function failedUpload(string $name): UploadedFile
    {
        $path = (string) \tempnam(\sys_get_temp_dir(), 'upload');
        \file_put_contents($path, 'RIFF-webp-placeholder');

        $this->tempFiles[] = $path;

        return new UploadedFile($path, $name, 'image/webp', UPLOAD_ERR_NO_TMP_DIR, false);
    }

    private function editor(): User
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        return $editor;
    }
}
