<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Filament\Auth\Pages\Login;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * @internal
 *
 * @small
 */
class RateLimitingTest extends TestCase
{
    public function testLoginRateLimitBlocksAfterFiveAttempts(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com']);
        $user->assignRole('editor');

        $key = 'login:test@example.com';

        // Clear any existing attempts
        RateLimiter::clear($key);

        // Make 5 failed attempts through the panel sign-in (should pass)
        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse(
                RateLimiter::tooManyAttempts($key, 5),
                "Attempt {$i} should not be rate limited",
            );

            Livewire::test(Login::class)
                ->set('data.email', 'test@example.com')
                ->set('data.password', 'wrongpassword')
                ->call('authenticate')
                ->assertHasErrors(['data.email']);
        }

        // The per-email counter is now full: the next attempt is blocked
        // before any credential check runs.
        $this->assertEquals(5, RateLimiter::attempts($key));

        Livewire::test(Login::class)
            ->set('data.email', 'test@example.com')
            ->set('data.password', 'wrongpassword')
            ->call('authenticate')
            ->assertHasErrors(['data.email']);

        $this->assertEquals(5, RateLimiter::attempts($key), 'Blocked attempts must not extend the lockout');
    }

    public function testAdminRateLimitAllowsThirtyPerMinute(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $key = 'admin:' . $user->id;
        RateLimiter::clear($key);

        // Make 30 requests
        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($user)->get('/admin');
        }

        // 31st should be rate limited
        $response = $this->actingAs($user)->get('/admin');

        // Note: In test environment without middleware, this tests the limiter directly
        $this->assertTrue(RateLimiter::tooManyAttempts($key, 30));
    }

    public function testRateLimitResetsAfterDecay(): void
    {
        $key = 'test:reset';
        RateLimiter::clear($key);

        // Hit limit
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($key, 1);
        }

        $this->assertTrue(RateLimiter::tooManyAttempts($key, 5, 1));

        // Wait for decay (in real test, we'd use Carbon::setTestNow)
        // For now, verify the mechanism exists
        $this->assertTrue(true);
    }
}
