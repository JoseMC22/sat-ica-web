<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Models\User;
use Tests\TestCase;

/**
 * @internal
 *
 * @small
 */
class SecurityHeadersTest extends TestCase
{
    public function testHstsHeaderOnHttps(): void
    {
        $response = $this->get('https://localhost/');

        $hsts = $response->headers->get('Strict-Transport-Security');
        $this->assertNotNull($hsts);
        $this->assertStringContainsString('max-age=31536000', $hsts);
        $this->assertStringContainsString('includeSubDomains', $hsts);
        $this->assertStringContainsString('preload', $hsts);
    }

    public function testXFrameOptionsDeny(): void
    {
        $response = $this->get('/');

        $this->assertEquals('DENY', $response->headers->get('X-Frame-Options'));
    }

    public function testXContentTypeOptionsNosniff(): void
    {
        $response = $this->get('/');

        $this->assertEquals('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function testReferrerPolicyStrictOrigin(): void
    {
        $response = $this->get('/');

        $this->assertEquals('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
    }

    public function testPermissionsPolicyRestrictive(): void
    {
        $response = $this->get('/');
        $policy   = $response->headers->get('Permissions-Policy');

        $this->assertStringContainsString('accelerometer=()', $policy);
        $this->assertStringContainsString('camera=()', $policy);
        $this->assertStringContainsString('geolocation=()', $policy);
        $this->assertStringContainsString('gyroscope=()', $policy);
        $this->assertStringContainsString('magnetometer=()', $policy);
        $this->assertStringContainsString('microphone=()', $policy);
        $this->assertStringContainsString('payment=()', $policy);
        $this->assertStringContainsString('usb=()', $policy);
    }

    public function testCrossOriginOpenerPolicySameOrigin(): void
    {
        $response = $this->get('/');

        $this->assertEquals('same-origin', $response->headers->get('Cross-Origin-Opener-Policy'));
    }

    public function testCrossOriginResourcePolicySameOrigin(): void
    {
        $response = $this->get('/');

        $this->assertEquals('same-origin', $response->headers->get('Cross-Origin-Resource-Policy'));
    }

    public function testCrossOriginEmbedderPolicyRequireCorp(): void
    {
        $response = $this->get('/');

        $this->assertEquals('require-corp', $response->headers->get('Cross-Origin-Embedder-Policy'));
    }

    public function testServerHeaderHidden(): void
    {
        $response = $this->get('/');

        $this->assertNull($response->headers->get('Server'));
    }

    public function testXPoweredByHeaderHidden(): void
    {
        $response = $this->get('/');

        $this->assertNull($response->headers->get('X-Powered-By'));
    }

    public function testCacheControlNoStoreForAdmin(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get('/admin');

        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
    }

    public function testPragmaNoCacheForAdmin(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get('/admin');

        $this->assertEquals('no-cache', $response->headers->get('Pragma'));
    }

    public function testExpiresZeroForAdmin(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get('/admin');

        $this->assertEquals('0', $response->headers->get('Expires'));
    }
}
