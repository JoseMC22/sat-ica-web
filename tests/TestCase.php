<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\ViewErrorBag;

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

        // Roles and permissions are not seed data: the
        // `insert_roles_and_permissions` migration establishes them on every
        // fresh schema, so the RBAC assertions run against the real matrix.
    }

    /**
     * Assert that the session has the given validation errors.
     *
     * This framework version only exposes `assertSessionHasErrors()` on
     * TestResponse, so the base test case no longer offers the helper that the
     * security suite calls. This is the same check, resolved from the session
     * instead of the response.
     */
    protected function assertSessionHasErrors(array|string $keys = [], ?string $format = null, string $errorBag = 'default'): void
    {
        $this->assertTrue(\session()->has('errors'), 'Session is missing the expected validation errors.');

        $fields = $this->sessionErrorFields($errorBag);

        foreach ((array) $keys as $key => $value) {
            $field = \is_int($key) ? $value : $key;

            $this->assertTrue(
                \in_array($field, $fields, true),
                "Session is missing an error for: {$field}",
            );
        }
    }

    /**
     * Field names carrying an error in the given session error bag.
     *
     * The session may hand the bag back as a ViewErrorBag, a MessageBag or the
     * plain array form produced by the array session driver.
     *
     * @return array<int, string>
     */
    private function sessionErrorFields(string $errorBag): array
    {
        $errors = \session('errors');

        if ($errors instanceof ViewErrorBag) {
            return $errors->getBag($errorBag)->keys();
        }

        if ($errors instanceof MessageBag) {
            return $errors->keys();
        }

        $errors = (array) $errors;

        if (isset($errors[$errorBag]['messages']) && \is_array($errors[$errorBag]['messages'])) {
            return \array_keys($errors[$errorBag]['messages']);
        }

        return \array_keys($errors);
    }
}
