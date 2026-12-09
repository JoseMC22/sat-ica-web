<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * `php artisan admin:create`: the first administrative account of a deployment.
 *
 * It replaces the old seeders the project no longer ships, so the checks are the
 * observable effects of the command: exit code, the stored row (hash, never the
 * plaintext) and that a rejected input leaves the database untouched.
 *
 * @internal
 *
 * @small
 */
class CreateAdminCommandTest extends TestCase
{
    public function testItCreatesTheAccountWithItsRoleAndAHash(): void
    {
        $this->artisan('admin:create', [
            '--email'    => 'Prensa@SAT-Ica.gob.pe',
            '--password' => 'UnaClaveLarga12+',
            '--role'     => 'editor',
            '--name'     => 'Prensa SAT Ica',
        ])->assertExitCode(0);

        $user = User::query()->where('email', 'prensa@sat-ica.gob.pe')->first();

        $this->assertNotNull($user, 'the command must store the account with a normalised email');
        $this->assertSame('Prensa SAT Ica', $user->name);
        $this->assertTrue($user->hasRole('editor'));
        $this->assertNotSame('UnaClaveLarga12+', $user->password, 'the plaintext password must never be stored');
        $this->assertTrue(Hash::check('UnaClaveLarga12+', $user->password));
    }

    public function testItRefusesAPasswordUnderTwelveCharactersAndStoresNothing(): void
    {
        $this->artisan('admin:create', [
            '--email'    => 'prensa@sat-ica.gob.pe',
            '--password' => 'corta123',
        ])->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'prensa@sat-ica.gob.pe']);
        $this->assertDatabaseCount('users', 0);
    }

    public function testItRefusesARoleOutsideTheAllowedSet(): void
    {
        $this->artisan('admin:create', [
            '--email'    => 'prensa@sat-ica.gob.pe',
            '--password' => 'UnaClaveLarga12+',
            '--role'     => 'publicidad',
        ])->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'prensa@sat-ica.gob.pe']);
    }

    public function testReRunningPromotesTheSameAccountWithoutDuplicatingIt(): void
    {
        $this->artisan('admin:create', [
            '--email'    => 'prensa@sat-ica.gob.pe',
            '--password' => 'UnaClaveVieja12+',
            '--role'     => 'editor',
        ])->assertExitCode(0);

        $this->artisan('admin:create', [
            '--email'    => 'prensa@sat-ica.gob.pe',
            '--password' => 'UnaClaveNueva12+',
            '--role'     => 'admin',
        ])->assertExitCode(0);

        $this->assertDatabaseCount('users', 1);

        $user = User::query()->where('email', 'prensa@sat-ica.gob.pe')->firstOrFail();

        $this->assertTrue(Hash::check('UnaClaveNueva12+', $user->password));
        $this->assertFalse(Hash::check('UnaClaveVieja12+', $user->password));
        $this->assertTrue($user->hasRole('admin'), 'the requested role is added');
        $this->assertTrue($user->hasRole('editor'), 'a re-run never removes a role');
    }
}
