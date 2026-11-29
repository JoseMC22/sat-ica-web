<?php

namespace Tests;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base test case.
 *
 * Security middleware (CSP, SecurityHeaders, rate limiting, CSRF) stays
 * ACTIVE: the tests in tests/Security verify it. Only opt out explicitly
 * inside a single test when structurally necessary.
 */
abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // RBAC roles must exist for authorization tests.
        $this->seed(RolesAndPermissionsSeeder::class);
    }
}
