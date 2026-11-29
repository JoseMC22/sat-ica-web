<?php

declare(strict_types=1);

use App\Models\Article;
use App\Models\Banner;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(
    TestCase::class,
    RefreshDatabase::class,
)->in('Feature');

uses(
    TestCase::class,
)->in('Unit');

uses(
    TestCase::class,
    RefreshDatabase::class,
)->in('Security');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions.
| Pest's `expect()` function gives you access to a set of "expectations" methods that
| you can use to assert different things. Here we define custom expectations.
|
*/

expect()->extend('toBeOne', fn () => $this->toBe(1));

expect()->extend('toBeZero', fn () => $this->toBe(0));

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code
| that is repeated across multiple tests. You can define helper functions
| here to avoid repetition.
|
*/

function actingAsAdmin(array $permissions = []): User
{
    $user = User::factory()->create();
    $user->assignRole('admin');

    if (! empty($permissions)) {
        $user->givePermissionTo($permissions);
    }

    return test()->actingAs($user);
}

function actingAsEditor(): User
{
    $user = User::factory()->create();
    $user->assignRole('editor');

    return test()->actingAs($user);
}

function actingAsAuthor(): User
{
    $user = User::factory()->create();
    $user->assignRole('author');

    return test()->actingAs($user);
}

function actingAsPublicidad(): User
{
    $user = User::factory()->create();
    $user->assignRole('publicidad');

    return test()->actingAs($user);
}

function createArticle(array $attributes = []): Article
{
    return Article::factory()->create($attributes);
}

function createBanner(array $attributes = []): Banner
{
    return Banner::factory()->create($attributes);
}

function createCategory(array $attributes = []): Category
{
    return Category::factory()->create($attributes);
}

/*
|--------------------------------------------------------------------------
| Hooks
|--------------------------------------------------------------------------
|
| You can use the following hooks to run code before and after each test.
| This is useful for setting up and tearing down test fixtures.
|
*/

beforeEach(static function (): void {
    // Ensure migrations are run
    Artisan::call('migrate:fresh', ['--force' => true]);

    // Seed roles and permissions
    Artisan::call('db:seed', ['--class' => 'RolesAndPermissionsSeeder', '--force' => true]);
});

afterEach(static function (): void {
    // Clean up any uploaded files
    Storage::disk('local')->deleteDirectory('testing');
});

/*
|--------------------------------------------------------------------------
| Datasets
|--------------------------------------------------------------------------
|
| Datasets allow you to run the same test with different data.
|
*/

dataset('article_statuses', ['draft', 'published', 'archived']);
dataset('user_roles', ['super-admin', 'admin', 'editor', 'author', 'publicidad', 'transparencia']);
dataset('banner_types', ['image', 'html', 'script']);
dataset('ad_zones', ['header', 'sidebar', 'footer', 'inline', 'popup']);
