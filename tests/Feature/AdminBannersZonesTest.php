<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BannerZone;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Banner listing grouped by advertising zone (S2-S8, S10).
 *
 * The screen implements design/sat-ica-admin-banners/02-por-zona.html: for the
 * press area the zone is the unit of work, so the page answers "does this space
 * have something live, and until when" before anything else, and it derives the
 * effective state from the scheduling window instead of trusting the stored
 * status (the daily expiry command can lag behind the clock).
 *
 * @internal
 *
 * @small
 */
class AdminBannersZonesTest extends TestCase
{
    public function testTheTrayShowsTheRealCreativeAndFallsBackWhenTheFileIsGone(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $zone = BannerZone::factory()->create(['name' => 'Home · hero']);

        Storage::disk('public')->put('banners/vigente.webp', 'contenido');

        Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'title'          => 'Con creatividad',
            'image_path'     => 'banners/vigente.webp',
            'status'         => 'published',
        ]);

        Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'title'          => 'Sin archivo',
            'image_path'     => 'banners/borrado.webp',
            'status'         => 'published',
        ]);

        $response = $this->actingAs($editor)->get('/admin/banners')->assertOk();

        // The card paints the uploaded creative...
        $response->assertSee('storage/banners/vigente.webp', false);
        $response->assertSee('preview has-image', false);

        // ...and a banner whose file is gone keeps the placeholder instead of
        // showing a broken image.
        $response->assertDontSee('storage/banners/borrado.webp', false);
        $response->assertSee('SAT ICA');
    }

    public function testTheStatusSelectIsLabelledInSpanish(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $this->actingAs($editor)
            ->get('/admin/banners/create')
            ->assertOk()
            ->assertSee('Borrador')
            ->assertSee('Publicado')
            ->assertSee('Vencido')
            ->assertSee('Archivado')
            // The stored values stay English for the database and the scope.
            ->assertSee('value="draft"', false);
    }

    public function testTheFormNoLongerOffersACustomLinkLabel(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        // A banner is only an image: the carousel supplies the single fixed
        // «Ver más…» link, so the form must not ask for a per-banner label.
        $this->actingAs($editor)
            ->get('/admin/banners/create')
            ->assertOk()
            ->assertDontSee('cta_label', false)
            ->assertDontSee('Texto del enlace');
    }

    public function testAnInvalidFullPageSubmissionReturnsToTheFormWithErrors(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        // No Accept: application/json — this is the browser form, so it must
        // come back with its error bag instead of a raw JSON body.
        $this->actingAs($editor)
            ->post('/admin/banners', ['title' => 'x'])
            ->assertRedirect()
            ->assertSessionHasErrors(['title', 'status']);
    }

    public function testListingGroupsBannersByZoneWithSizeCountAndRotation(): void
    {
        $zone = BannerZone::factory()->create([
            'name' => 'Home · hero', 'key' => 'home-hero', 'width' => 1280, 'height' => 320,
        ]);

        Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'title'          => 'Vencimientos de enero 2026',
            'weight'         => 10,
        ]);

        Banner::factory()->expired()->create([
            'banner_zone_id' => $zone->id,
            'title'          => 'Feria informativa Ica',
            'weight'         => 10,
        ]);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSee('Home · hero');
        $response->assertSee('1280 × 320');
        // Two banners in the zone, only one of them rotates today.
        $response->assertSee('2 banners · 1 activo');
        $response->assertSee('Rota por peso (10)');
        $response->assertSee('Vencimientos de enero 2026');
        $response->assertSee('Feria informativa Ica');
    }

    public function testHeadlineCountsByEffectiveStateAndLeavesArchivedOut(): void
    {
        $zone = BannerZone::factory()->create(['name' => 'Home · hero']);

        Banner::factory()->published()->count(2)->create(['banner_zone_id' => $zone->id]);
        Banner::factory()->create(['banner_zone_id' => $zone->id, 'status' => 'draft']);
        // Stored as published but its window closed: it reads as expired today.
        Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'status'         => 'published',
            'starts_at'      => \now()->subDays(10),
            'ends_at'        => \now()->subDay(),
        ]);
        Banner::factory()->create(['banner_zone_id' => $zone->id, 'status' => 'archived']);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSeeText('1 zona');
        $response->assertSeeText('2 publicados');
        $response->assertSeeText('1 en borrador');
        $response->assertSeeText('1 vencido');
    }

    public function testExpiredIsDerivedFromTheEndDateAndNotFromTheStoredStatus(): void
    {
        $zone = BannerZone::factory()->create(['name' => 'Home · hero']);

        $banner = Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'title'          => 'Campaña del mes pasado',
            'status'         => 'published',
            'starts_at'      => \now()->subDays(20),
            'ends_at'        => \now()->subDays(3),
        ]);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSee('Vencido');
        $response->assertSee('is-expired', false);
        $response->assertSee('Sin pauta vigente');

        // The stored record is untouched: the state is derived at render time.
        $this->assertSame('published', $banner->fresh()?->status);
    }

    public function testOpenEndedBannerNeverExpires(): void
    {
        $zone = BannerZone::factory()->create(['name' => 'Home · hero']);

        Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'status'         => 'published',
            'starts_at'      => null,
            'ends_at'        => null,
        ]);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSee('Sin vigencia definida');
        $response->assertSee('Publicado');
        $response->assertDontSee('Vencido');
    }

    public function testBannerWithoutClicksPrintsNoNumbers(): void
    {
        $zone = BannerZone::factory()->create(['name' => 'Noticias · sidebar']);

        Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'clicks'         => 0,
        ]);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSee('Sin métricas todavía');
        // S1: neither the impression counter nor the CTR survives.
        $response->assertDontSee('impr.');
        $response->assertDontSee('0 %');
    }

    public function testTheClickCounterIsTheOnlyMetricAndIsFormattedForReading(): void
    {
        $zone = BannerZone::factory()->create(['name' => 'Home · hero']);

        Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'clicks'         => 318,
        ]);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSeeText('318 clics');
        // Only the click remains: no impressions column, no derived CTR.
        $response->assertDontSee('impr.');
        $response->assertDontSee('2,5 %');
    }

    public function testEmptyZoneInvitesToCreateItsFirstBanner(): void
    {
        $zone = BannerZone::factory()->create(['name' => 'Transparencia · pie']);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSee('Esta zona no tiene banners.');
        $response->assertSee('0 banners · 0 activos');
        $response->assertSee('Zona sin uso');
        $response->assertSee('Crear banner para esta zona');
        // The action preselects that zone in the creation form.
        $response->assertSee('zone=' . $zone->id, false);
    }

    public function testOnlyDraftsOfferThePublishAction(): void
    {
        $zone = BannerZone::factory()->create(['name' => 'Home · hero']);

        $draft = Banner::factory()->create(['banner_zone_id' => $zone->id, 'status' => 'draft']);
        $live  = Banner::factory()->published()->create(['banner_zone_id' => $zone->id]);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSee(\route('admin.banners.publish', $draft), false);
        $response->assertDontSee(\route('admin.banners.publish', $live), false);
    }

    public function testPublishingADraftFromTheListingPublishesIt(): void
    {
        $zone   = BannerZone::factory()->create(['name' => 'Home · hero']);
        $banner = Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'title'          => 'Declaraciones en línea',
            'status'         => 'draft',
        ]);

        $response = $this->actingAs($this->editor())
            ->post('/admin/banners/' . $banner->id . '/publish');

        $response->assertRedirect(\route('admin.banners.index'));
        $response->assertSessionHas('status', static fn (string $status): bool => \str_contains($status, 'publicado'));

        $this->assertSame('published', $banner->fresh()?->status);
    }

    public function testPublishingSomethingThatIsNotADraftIsRefused(): void
    {
        $zone   = BannerZone::factory()->create(['name' => 'Home · hero']);
        $banner = Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'status'         => 'archived',
        ]);

        $response = $this->actingAs($this->editor())
            ->post('/admin/banners/' . $banner->id . '/publish');

        $response->assertRedirect(\route('admin.banners.index'));
        $response->assertSessionHas('error');

        $this->assertSame('archived', $banner->fresh()?->status);
    }

    public function testSearchNarrowsTheGroupedListing(): void
    {
        $hero = BannerZone::factory()->create(['name' => 'Home · hero']);
        $band = BannerZone::factory()->create(['name' => 'Home · banda media']);

        Banner::factory()->create(['banner_zone_id' => $hero->id, 'title' => 'Vencimientos de enero']);
        Banner::factory()->create(['banner_zone_id' => $band->id, 'title' => 'Feria informativa Ica']);

        $response = $this->actingAs($this->editor())->get('/admin/banners?search=Vencimientos');

        $response->assertOk();
        $response->assertSee('Home · hero');
        $response->assertDontSee('Feria informativa Ica');
    }

    public function testBannersWithoutZoneGetTheirOwnSection(): void
    {
        Banner::factory()->create([
            'banner_zone_id' => null,
            'title'          => 'Campaña sin espacio',
        ]);

        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSee('Sin zona asignada');
        $response->assertSee('Campaña sin espacio');
    }

    public function testWithoutZonesTheListingExplainsWhatIsMissing(): void
    {
        $response = $this->actingAs($this->editor())->get('/admin/banners');

        $response->assertOk();
        $response->assertSee('No hay zonas publicitarias definidas');
    }

    private function editor(): User
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        return $editor;
    }
}
