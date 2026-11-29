<?php

namespace Tests\Security;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_hsts_header_on_https(): void
    {
        $response = $this->get('/', [], [], [], ['HTTPS' => 'on']);
        
        $this->assertStringContainsString('Strict-Transport-Security', $response->headers->get('Strict-Transport-Security'));
        $this->assertStringContainsString('max-age=31536000', $response->headers->get('Strict-Transport-Security'));
        $this->assertStringContainsString('includeSubDomains', $response->headers->get('Strict-Transport-Security'));
        $this->assertStringContainsString('preload', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_x_frame_options_deny(): void
    {
        $response = $this->get('/');
        
        $this->assertEquals('DENY', $response->headers->get('X-Frame-Options'));
    }

    public function test_x_content_type_options_nosniff(): void
    {
        $response = $this->get('/');
        
        $this->assertEquals('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_referrer_policy_strict_origin(): void
    {
        $response = $this->get('/');
        
        $this->assertEquals('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
    }

    public function test_permissions_policy_restrictive(): void
    {
        $response = $this->get('/');
        $policy = $response->headers->get('Permissions-Policy');
        
        $this->assertStringContainsString('accelerometer=()', $policy);
        $this->assertStringContainsString('camera=()', $policy);
        $this->assertStringContainsString('geolocation=()', $policy);
        $this->assertStringContainsString('gyroscope=()', $policy);
        $this->assertStringContainsString('magnetometer=()', $policy);
        $this->assertStringContainsString('microphone=()', $policy);
        $this->assertStringContainsString('payment=()', $policy);
        $this->assertStringContainsString('usb=()', $policy);
    }

    public function test_cross_origin_opener_policy_same_origin(): void
    {
        $response = $this->get('/');
        
        $this->assertEquals('same-origin', $response->headers->get('Cross-Origin-Opener-Policy'));
    }

    public function test_cross_origin_resource_policy_same_origin(): void
    {
        $response = $this->get('/');
        
        $this->assertEquals('same-origin', $response->headers->get('Cross-Origin-Resource-Policy'));
    }

    public function test_cross_origin_embedder_policy_require_corp(): void
    {
        $response = $this->get('/');
        
        $this->assertEquals('require-corp', $response->headers->get('Cross-Origin-Embedder-Policy'));
    }

    public function test_server_header_hidden(): void
    {
        $response = $this->get('/');
        
        $this->assertNull($response->headers->get('Server'));
    }

    public function test_x_powered_by_header_hidden(): void
    {
        $response = $this->get('/');
        
        $this->assertNull($response->headers->get('X-Powered-By'));
    }

    public function test_cache_control_no_store_for_admin(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole('admin');
        
        $response = $this->actingAs($user)->get('/admin');
        
        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
    }

    public function test_pragma_no_cache_for_admin(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole('admin');
        
        $response = $this->actingAs($user)->get('/admin');
        
        $this->assertEquals('no-cache', $response->headers->get('Pragma'));
    }

    public function test_expires_zero_for_admin(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole('admin');
        
        $response = $this->actingAs($user)->get('/admin');
        
        $this->assertEquals('0', $response->headers->get('Expires'));
    }
}