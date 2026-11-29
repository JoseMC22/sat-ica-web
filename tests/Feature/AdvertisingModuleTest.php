<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BannerZone;
use App\Models\User;
use App\Services\BannerRotationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Advertising module (S8) with anonymized tracking and strict link sanitizing (S3).
 *
 * Privacy contract: the impression/click columns are plain counters. No row,
 * cookie, log line or session entry links a view or a click to a person.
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

    public function testImpressEndpointCountsExactlyOneImpressionPerRequest(): void
    {
        $banner = Banner::factory()->published()->create(['impressions' => 0]);

        $response = $this->get('/banners/' . $banner->id . '/img');

        $response->assertOk();
        // Privacy (S8): the tracking pixel never sets a cookie or a session.
        $this->assertSame([], $response->headers->getCookies());
        $this->assertSame(1, (int) $banner->fresh()->impressions);

        $this->get('/banners/' . $banner->id . '/img')->assertOk();
        $this->assertSame(2, (int) $banner->fresh()->impressions);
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

        // The public zone is server-rendered: the click and the impression are
        // plain links, and the excluded banners never reach the markup.
        $this->get('/')
            ->assertOk()
            ->assertSee(\route('banners.click', $active), false)
            ->assertSee(\route('banners.impress', $active), false)
            ->assertSee((string) $active->alt_text, false)
            ->assertSee('storage/' . (string) $active->image_path, false);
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

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['link_url']);

        $this->assertDatabaseMissing('banners', ['title' => 'Banner sospechoso']);
    }
}
