<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Auth\Pages\Login;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * @internal
 *
 * @small
 */
class AdminLoginFlowTest extends TestCase
{
    public function testStandaloneLoginRouteIsRemoved(): void
    {
        $this->assertFalse(Route::has('login'));
        $this->assertFalse(Route::has('login.store'));
        $this->get('/login')->assertNotFound();
    }

    public function testUnauthenticatedAdminVisitLeadsToSignIn(): void
    {
        $this->get('/admin')->assertRedirect();
    }

    public function testSignInPageIsRenderedAtAdminLogin(): void
    {
        $page = $this->get(\route('filament.admin.auth.login'))
            ->assertOk();

        // The Livewire component MUST be in the HTML: the artboard form lives
        // inside it, otherwise wire:submit never binds and the browser sends a
        // real POST to /admin/login (GET-only) -> 405 Method Not Allowed.
        $page->assertSeeLivewire(Login::class);

        // The complete artboard markup: brand wall + sign-in card + no Filament chrome
        $page->assertSee('satica-signin', false)
            ->assertSee('wall-brand', false)
            ->assertSee('wall-copy', false)
            ->assertSee('form-side', false)
            ->assertSee('btn-primary', false)
            ->assertSee('Iniciar sesión', false)
            ->assertSee('wire:submit="authenticate"', false)
            ->assertDontSee('fi-simple', false)
            ->assertDontSee('fi-body', false)
            ->assertDontSee('Sign in', false);
    }

    public function testAuthenticatedUserReachesArticlesModule(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        $this->actingAs($user)
            ->get(\route('admin.articles.index'))
            ->assertOk()
            ->assertSee('Noticias', false)
            ->assertSee('Nuevo artículo', false);
    }

    public function testPanelHomeLandsOnArticlesWithoutRedirectLoop(): void
    {
        // The Filament panel has no dashboard page: /admin must send the
        // authenticated staff member to the news module, never to itself.
        $user = User::factory()->create();
        $user->assignRole('editor');

        $response = $this->actingAs($user)->get('/admin');

        $response->assertRedirect(\route('admin.articles.index'));
        $this->assertSame(
            \route('admin.articles.index'),
            $response->headers->get('Location'),
            'Panel home must land on the news module, not on /admin itself (redirect loop).',
        );
    }

    public function testGuestIsSentToSignInFromPanelHome(): void
    {
        $this->get('/admin')->assertRedirect(\route('filament.admin.auth.login'));
    }

    public function testPostToSignInRouteIsNotAllowed(): void
    {
        // Regression guard: the sign-in is a Livewire page (GET only). If the
        // form ever leaves the component again, the browser would POST here.
        $this->post('/admin/login', [])->assertStatus(405);
    }

    public function testSuccessfulLoginRedirectsToArticlesModule(): void
    {
        $user = User::factory()->create([
            'email'    => 'prensa@example.test',
            'password' => 'Prensa#2026',
        ]);
        $user->assignRole('editor');

        RateLimiter::clear('login:prensa@example.test');

        Livewire::test(Login::class)
            ->set('data.email', 'prensa@example.test')
            ->set('data.password', 'Prensa#2026')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(\route('admin.articles.index'));
    }

    public function testWrongPasswordRecordsPerEmailAttempt(): void
    {
        $user = User::factory()->create([
            'email'    => 'prensa2@example.test',
            'password' => 'Prensa#2026',
        ]);
        $user->assignRole('editor');

        RateLimiter::clear('login:prensa2@example.test');

        Livewire::test(Login::class)
            ->set('data.email', 'prensa2@example.test')
            ->set('data.password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors(['data.email']);

        $this->assertSame(1, RateLimiter::attempts('login:prensa2@example.test'));
    }
}
