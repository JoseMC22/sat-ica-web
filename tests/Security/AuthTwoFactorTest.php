<?php

namespace Tests\Security;

use Tests\TestCase;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

class AuthTwoFactorTest extends TestCase
{
    public function test_2fa_required_for_admin_role(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        
        $this->actingAs($user);
        
        // Access admin panel without 2FA verified
        $response = $this->get('/admin');
        
        // Should redirect to 2FA challenge
        $this->assertEquals(302, $response->status());
        $this->assertStringContainsString('two-factor', $response->headers->get('Location'));
    }

    public function test_2fa_not_required_for_public_routes(): void
    {
        $response = $this->get('/');
        
        $this->assertEquals(200, $response->status());
    }

    public function test_2fa_setup_generates_valid_secret(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        
        $this->actingAs($user);
        
        $response = $this->get('/two-factor/setup');
        
        $this->assertEquals(200, $response->status());
        $this->assertStringContainsString('qr-code', $response->getContent());
        $this->assertNotEmpty($user->fresh()->two_factor_secret);
    }

    public function test_2fa_verification_with_valid_code(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        
        // Enable 2FA with known secret
        $secret = 'JBSWY3DPEHPK3PXP'; // Base32 for "testsecret"
        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_enabled' => true,
        ])->save();
        
        $google2fa = new Google2FA();
        $validCode = $google2fa->getCurrentOTP($secret);
        
        $this->actingAs($user);
        
        // Submit valid 2FA code
        $response = $this->post('/two-factor/challenge', [
            'code' => $validCode,
        ]);
        
        $this->assertEquals(302, $response->status());
        $this->assertTrue(session()->has('2fa_verified'));
    }

    public function test_2fa_verification_rejects_invalid_code(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        
        $user->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_enabled' => true,
        ])->save();
        
        $this->actingAs($user);
        
        $response = $this->post('/two-factor/challenge', [
            'code' => '000000',
        ]);
        
        $this->assertEquals(302, $response->status());
        $this->assertFalse(session()->has('2fa_verified'));
        $this->assertSessionHasErrors('code');
    }

    public function test_2fa_rate_limiting(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        
        $user->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_enabled' => true,
        ])->save();
        
        $this->actingAs($user);
        
        // Make 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post('/two-factor/challenge', ['code' => '000000']);
        }
        
        // 6th should be rate limited
        $response = $this->post('/two-factor/challenge', ['code' => '000000']);
        
        $this->assertEquals(429, $response->status());
    }

    public function test_2fa_recovery_codes_work(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        
        $recoveryCodes = ['ABCDEF123456', '789012GHIJKL'];
        $user->forceFill([
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
            'two_factor_enabled' => true,
        ])->save();
        
        $this->actingAs($user);
        
        $response = $this->post('/two-factor/challenge', [
            'recovery_code' => 'ABCDEF123456',
        ]);
        
        $this->assertEquals(302, $response->status());
        $this->assertTrue(session()->has('2fa_verified'));
        
        // Code should be consumed
        $user->refresh();
        $codes = json_decode(decrypt($user->two_factor_recovery_codes), true);
        $this->assertNotContains('ABCDEF123456', $codes);
    }
}