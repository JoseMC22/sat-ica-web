<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BannerZone;
use App\Models\User;
use App\Services\BannerRotationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Advertising module (S8) with anonymized tracking and strict link sanitizing (S3).
 *
 * Privacy contract: the click column is the only counter left (S1: impressions
 * were dropped, only clicks matter). No row, cookie, log line or session entry
 * links a click to a person.
 *
 * @internal
 *
 * @small
 */
class AdvertisingModuleTest extends TestCase
{
    public function testAdminBannerScreensAreReachableForEditor(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $banners = Banner::factory()->count(2)->create();

        $this->actingAs($editor)->get('/admin/banners')->assertOk()->assertSee('Publicidad');
        $this->actingAs($editor)->get('/admin/banners/create')->assertOk();
        $this->actingAs($editor)->get('/admin/banners/' . $banners->first()->id . '/edit')->assertOk();
    }

    public function testEditorCanCreateUpdateAndSoftDeleteBannerWithUploadedImage(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $zone = BannerZone::factory()->create(['key' => 'header']);

        $response = $this->actingAs($editor)->post('/admin/banners', [
            'banner_zone_id' => $zone->id,
            'title'          => 'Campaña tributaria',
            'alt_text'       => 'Afiche de la campaña tributaria',
            'link_url'       => 'https://www.gob.pe/sat-ica',
            'is_clickable'   => '1',
            'weight'         => 50,
            'status'         => 'published',
            'image'          => UploadedFile::fake()->image('banner.jpg', 1200, 300),
        ]);

        $response->assertRedirect('/admin/banners');

        $banner = Banner::query()->where('title', 'Campaña tributaria')->first();

        $this->assertInstanceOf(Banner::class, $banner);
        $this->assertSame('published', $banner->status);
        $this->assertSame(50, $banner->weight);
        $this->assertTrue($banner->is_clickable);
        $this->assertIsString($banner->image_path);
        $this->assertStringEndsWith('.webp', (string) $banner->image_path);
        Storage::disk('public')->assertExists((string) $banner->image_path);

        // Every banner lifecycle event lands in the immutable audit trail (S3).
        $this->assertDatabaseHas('audits', [
            'auditable_type' => Banner::class,
            'auditable_id'   => $banner->id,
            'event'          => 'created',
        ]);

        // Update keeps the stored image when no new file is submitted.
        $this->actingAs($editor)
            ->put('/admin/banners/' . $banner->id, [
                'banner_zone_id' => $zone->id,
                'title'          => 'Campaña tributaria 2026',
                'alt_text'       => 'Afiche actualizado',
                'link_url'       => 'https://www.gob.pe/sat-ica/campana',
                'weight'         => 80,
                'status'         => 'published',
            ])
            ->assertRedirect('/admin/banners');

        $banner->refresh();

        $this->assertSame('Campaña tributaria 2026', $banner->title);
        $this->assertSame(80, $banner->weight);
        $this->assertFalse($banner->is_clickable);
        $this->assertStringEndsWith('.webp', (string) $banner->image_path);
        $this->assertDatabaseHas('audits', [
            'auditable_type' => Banner::class,
            'auditable_id'   => $banner->id,
            'event'          => 'updated',
        ]);

        // Destroy is a soft delete: the row and its audit trail survive.
        $this->actingAs($editor)
            ->delete('/admin/banners/' . $banner->id)
            ->assertRedirect('/admin/banners');

        $this->assertSoftDeleted('banners', ['id' => $banner->id]);
        $this->assertDatabaseHas('audits', [
            'auditable_type' => Banner::class,
            'auditable_id'   => $banner->id,
            'event'          => 'deleted',
        ]);
    }

    public function testTheImpressionPixelNoLongerExists(): void
    {
        $banner = Banner::factory()->published()->create();

        // The route is gone from the router entirely, not only disabled.
        $this->assertFalse(Route::has('banners.impress'));
        $this->assertFalse(\collect(Route::getRoutes()->getRoutes())->contains(
            static fn ($route): bool => $route->uri() === 'banners/{banner}/img',
        ));

        // An old pixel embedded in a third-party page now answers a plain 404
        // instead of counting anything.
        $this->get('/banners/' . $banner->id . '/img')->assertNotFound();
    }

    public function testTheBannersTableNoLongerStoresImpressions(): void
    {
        $this->assertFalse(Schema::hasColumn('banners', 'impressions'));

        // The click counter is the only performance figure that survives.
        $this->assertTrue(Schema::hasColumn('banners', 'clicks'));
    }

    public function testBannersAreOnlyForEditorAndAdmin(): void
    {
        $banner  = Banner::factory()->create(['title' => 'Campaña institucional']);
        $editUrl = '/admin/banners/' . $banner->id . '/edit';
        $putUrl  = '/admin/banners/' . $banner->id;

        $publicidad = User::factory()->create();
        $publicidad->assignRole('publicidad');

        // The publicity role keeps its permissions but no longer reaches the
        // banner screens: editorial approval is required (S2).        $this->actingAs($publicidad)->get('/admin/banners')->assertForbidden();
        $this->actingAs($publicidad)->get('/admin/banners/create')->assertForbidden();
        $this->actingAs($publicidad)
            ->post('/admin/banners', ['title' => 'Banner ajeno', 'status' => 'published'])
            ->assertForbidden();
        $this->actingAs($publicidad)->get($editUrl)->assertForbidden();
        $this->actingAs($publicidad)
            ->put($putUrl, ['title' => 'Título secuestrado', 'status' => 'published'])
            ->assertForbidden();
        $this->actingAs($publicidad)
            ->post('/admin/banners/' . $banner->id . '/publish')
            ->assertForbidden();
        $this->actingAs($publicidad)
            ->delete('/admin/banners/' . $banner->id)
            ->assertForbidden();

        // Nothing was created, renamed, published or deleted.
        $this->assertDatabaseCount('banners', 1);
        $this->assertSame('draft', $banner->fresh()?->status);
        $this->assertSame('Campaña institucional', $banner->fresh()?->title);

        // Both editorial roles keep the whole module.
        foreach (['editor', 'admin'] as $roleName) {
            $user = User::factory()->create();
            $user->assignRole($roleName);

            $this->actingAs($user)->get('/admin/banners')->assertOk();
            $this->actingAs($user)->get('/admin/banners/create')->assertOk();
            $this->actingAs($user)->get($editUrl)->assertOk();
        }

        // With no module left for it, the panel must not even admit the role:
        // admitting it only landed the user on a 403.
        $this->actingAs($publicidad)->get('/admin')->assertForbidden();
    }

    public function testClickEndpointCountsClickAndRedirectsToLinkUrl(): void
    {
        $banner = Banner::factory()->published()->create([
            'is_clickable' => true,
            'link_url'     => 'https://www.gob.pe/sat-ica',
            'clicks'       => 0,
        ]);

        $response = $this->get('/banners/' . $banner->id . '/click');

        $response->assertRedirect('https://www.gob.pe/sat-ica');
        $this->assertSame(1, (int) $banner->fresh()->clicks);
    }

    public function testRotationOnlyExposesPublishedBannerInsideDateWindow(): void
    {
        $zone = BannerZone::factory()->create(['key' => 'header']);

        $active = Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'starts_at'      => \now()->subDay(),
            'ends_at'        => \now()->addDay(),
            'is_clickable'   => true,
            'link_url'       => 'https://www.gob.pe/sat-ica',
        ]);

        Banner::factory()->published()->create([
            'banner_zone_id' => $zone->id,
            'starts_at'      => \now()->subDays(30),
            'ends_at'        => \now()->subDays(2),
        ]);

        Banner::factory()->create([
            'banner_zone_id' => $zone->id,
            'starts_at'      => null,
            'ends_at'        => null,
        ]);

        $selected = \app(BannerRotationService::class)->selectForZone('header', 5);

        $this->assertCount(1, $selected);
        $this->assertSame($active->id, $selected->first()?->id);

        // The home no longer renders the public banner zone; the rotation
        // contract is service-level, and no banner markup leaks to the home.
        $this->get('/')->assertOk()
            ->assertDontSee(\route('banners.click', $active), false);
    }

    public function testBannerRejectsJavascriptLinkScheme(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('editor');

        $zone = BannerZone::factory()->create(['key' => 'header']);

        $response = $this->actingAs($editor)->post('/admin/banners', [
            'banner_zone_id' => $zone->id,
            'title'          => 'Banner sospechoso',
            'link_url'       => 'javascript:alert(1)',
            'weight'         => 10,
            'status'         => 'published',
        ]);

        // A full-page form comes back with its error bag, not with JSON.
        $response->assertRedirect()
            ->assertSessionHasErrors(['link_url']);

        $this->assertDatabaseMissing('banners', ['title' => 'Banner sospechoso']);
    }
}
