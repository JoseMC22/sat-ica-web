<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HeroSection;
use App\Models\User;
use Database\Seeders\HeroSectionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Editable hero of the home page ("banner principal", S1-S5).
 *
 * The hero is the frame of the portada: its photograph, its only <h1>, the lead
 * and the two calls to action stopped being Blade literals, so this suite fixes
 * the contract of the panel screen that edits them, the fallback that keeps a
 * fresh install rendering the frontis, and the destination whitelist (S4) that
 * stops a `javascript:` value from ever reaching the rendered page.
 *
 * Tracked in odd/tasks/hero-principal-editable.md.
 *
 * @internal
 *
 * @small
 */
class AdminHeroSectionTest extends TestCase
{
    /**
     * S2: the screen exists, opens with the stored copy and shows the preview
     * slot of the background photograph.
     */
    public function testTheEditorialTeamOpensTheScreenWithTheCurrentCopy(): void
    {
        $this->actingAs($this->editor())
            ->get(\route('admin.hero.edit'))
            ->assertOk()
            ->assertSee('Banner principal')
            ->assertSee('Administración tributaria transparente al servicio de Ica')
            ->assertSee('Conoce la institución')
            ->assertSee('Últimas noticias');
    }

    /**
     * S1 + S2: saving the copy changes what the public home renders.
     */
    public function testSavingTheCopyChangesThePublicHome(): void
    {
        $this->actingAs($this->editor())
            ->put(\route('admin.hero.update'), $this->copy())
            ->assertRedirect(\route('admin.hero.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('hero_sections', [
            'title'             => 'Ica tributa en línea',
            'primary_cta_url'   => '/normativa',
            'secondary_cta_url' => '#noticias',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Ica tributa en línea')
            ->assertSee('Trámites, normativa y noticias del SAT Ica en una sola portada accesible.')
            ->assertSee('Trámites y normativa')
            ->assertSee('href="/normativa"', false)
            ->assertSee('Ver noticias')
            ->assertSee('href="#noticias"', false);
    }

    /**
     * S3: without an upload the portada keeps the frontis photograph, so a
     * fresh install never shows a hero without its image.
     */
    public function testTheFrontisPhotographStaysUntilABackgroundIsUploaded(): void
    {
        $this->assertNull(HeroSection::current()->background_image_path);

        $this->get('/')
            ->assertOk()
            ->assertSee('frontis.jpeg');
    }

    /**
     * S1 + S2: uploading a background stores it through the hardened pipeline,
     * the panel previews it and the portada renders that file.
     */
    public function testUploadingABackgroundPreviewsItAndRendersIt(): void
    {
        Storage::fake('public');

        $this->actingAs($this->editor())
            ->put(\route('admin.hero.update'), $this->copy([
                'background_image' => UploadedFile::fake()->image('portada.jpg', 1920, 480),
            ]))
            ->assertRedirect(\route('admin.hero.edit'))
            ->assertSessionHas('status');

        $path = HeroSection::current()->background_image_path;

        $this->assertIsString($path);
        $this->assertNotSame('', $path);
        Storage::disk('public')->assertExists($path);

        $url = Storage::disk('public')->url($path);

        $this->actingAs($this->editor())
            ->get(\route('admin.hero.edit'))
            ->assertOk()
            ->assertSee($url, false);

        $this->get('/')
            ->assertOk()
            ->assertSee($url, false)
            ->assertDontSee('src="' . \asset(HeroSection::FALLBACK_IMAGE) . '"', false);

        // Replacing the copy alone keeps the photograph that is already there.
        $this->actingAs($this->editor())
            ->put(\route('admin.hero.update'), $this->copy(['title' => 'Portada con la misma foto']))
            ->assertRedirect(\route('admin.hero.edit'));

        $this->assertSame($path, HeroSection::current()?->background_image_path);
    }

    /**
     * S4: a destination outside http/https, an internal path and an anchor is
     * rejected and nothing at all is stored.
     */
    public function testADangerousDestinationIsRejectedAndNothingIsStored(): void
    {
        $original = HeroSection::current();

        $this->actingAs($this->editor())
            ->from(\route('admin.hero.edit'))
            ->put(\route('admin.hero.update'), $this->copy([
                'title'           => 'Portada secuestrada',
                'primary_cta_url' => 'javascript:alert(1)',
            ]))
            ->assertRedirect(\route('admin.hero.edit'));

        $this->assertSessionHasErrors(['primary_cta_url']);

        $this->assertDatabaseCount('hero_sections', 1);
        $this->assertDatabaseHas('hero_sections', [
            'id'    => $original->id,
            'title' => $original->title,
        ]);
        $this->assertDatabaseMissing('hero_sections', ['title' => 'Portada secuestrada']);
    }

    /**
     * S2: the screen belongs to the press area only.
     */
    public function testOnlyTheEditorialRolesReachTheScreen(): void
    {
        $publicidad = User::factory()->create();
        $publicidad->assignRole('publicidad');

        $this->actingAs($publicidad)->get(\route('admin.hero.edit'))->assertForbidden();
        $this->actingAs($publicidad)
            ->put(\route('admin.hero.update'), $this->copy())
            ->assertForbidden();

        $this->assertDatabaseMissing('hero_sections', ['title' => 'Ica tributa en línea']);

        foreach (['editor', 'admin'] as $roleName) {
            $user = User::factory()->create();
            $user->assignRole($roleName);

            $this->actingAs($user)->get(\route('admin.hero.edit'))->assertOk();
        }
    }

    /**
     * S3: the seeder creates the single row once and never overwrites what the
     * editorial team already wrote.
     */
    public function testTheSeederCreatesOneRowAndNeverOverwritesIt(): void
    {
        $this->seed(HeroSectionSeeder::class);
        $this->seed(HeroSectionSeeder::class);

        $this->assertDatabaseCount('hero_sections', 1);

        $hero = HeroSection::current();
        $hero->update(['title' => 'Título escrito por prensa']);

        $this->seed(HeroSectionSeeder::class);

        $this->assertDatabaseCount('hero_sections', 1);
        $this->assertSame('Título escrito por prensa', HeroSection::current()?->title);
    }

    /**
    /**
     * S2: a transfer PHP could not complete is reported by its own cause.
     *
     * PHP's "no temp directory" error is what `php artisan serve` produces on
     * Windows: the command strips TMP/TEMP from the child process, so every
     * upload lands as error 6. Reporting it as an oversized file sent the editor
     * to shrink a 384 KB WebP that never arrived.
     */
    public function testAFailedTransferIsExplainedByItsCauseAndNotByTheSize(): void
    {
        $this->seed(HeroSectionSeeder::class);

        $path = (string) \tempnam(\sys_get_temp_dir(), 'hero');
        \file_put_contents($path, 'RIFF-webp-placeholder');

        $file = new UploadedFile($path, 'portada.webp', 'image/webp', UPLOAD_ERR_NO_TMP_DIR, false);

        $this->actingAs($this->editor())
            ->put(\route('admin.hero.update'), $this->copy(['background_image' => $file]))
            ->assertSessionHasErrors([
                'background_image' => 'El servidor no tiene un directorio temporal escribible, así que la imagen no llegó (no es el tamaño). Avisá a quien administra el servidor.',
            ]);

        $this->assertNull(HeroSection::current()->background_image_path);
    }

    /**
     * S2: a file over the limit is refused before anything is stored, naming its
     * real weight and the limit instead of a bare number of kilobytes.
     */
    public function testAnOversizedImageIsRefusedWithItsRealWeight(): void
    {
        $this->seed(HeroSectionSeeder::class);

        $this->actingAs($this->editor())
            ->put(\route('admin.hero.update'), $this->copy([
                'background_image' => UploadedFile::fake()->image('portada.webp')->size(6000),
            ]))
            ->assertSessionHasErrors([
                'background_image' => 'La imagen pesa 5,9 MB y el máximo es 5 MB.',
            ]);

        $this->assertNull(HeroSection::current()->background_image_path);
    }

    /**
     * Copy used by the successful updates of this suite.
     *
     * @return array<string, string>
     */
    private function copy(array $overrides = []): array
    {
        return [
            'title'               => 'Ica tributa en línea',
            'lead'                => 'Trámites, normativa y noticias del SAT Ica en una sola portada accesible.',
            'primary_cta_label'   => 'Trámites y normativa',
            'primary_cta_url'     => '/normativa',
            'secondary_cta_label' => 'Ver noticias',
            'secondary_cta_url'   => '#noticias',
            ...$overrides,
        ];
    }

    private function editor(): User
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        return $editor;
    }
}
