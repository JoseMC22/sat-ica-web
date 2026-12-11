<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\HeroSectionController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\OrgUnitController;
use App\Http\Controllers\BannerTrackingController;
use App\Http\Controllers\DeudasController;
use App\Http\Controllers\TwoFactor\TwoFactorChallengeController;
use App\Http\Controllers\TwoFactor\TwoFactorSetupController;
use App\Http\Middleware\AdvancedRateLimit;
use App\Models\AboutPage;
use App\Models\Article;
use App\Models\HeroSection;
use App\Models\LegalDocument;
use App\Models\TransparencyItem;
use App\Services\BannerRotationService;
use App\Services\OrgChartService;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Spatie\Permission\Middleware\RoleMiddleware;

Route::get('/', static fn () => view('welcome', [
    'featuredNews' => Article::query()
        ->where('status', 'published')
        ->whereNotNull('published_at')
        ->where('published_at', '<=', now())
        ->orderByDesc('published_at')
        ->limit(3)
        ->with('category')
        ->get(),
    // Hero carousel: the editable hero (its photograph is slide 1) and, behind
    // it, the banners of the `home-hero` zone in display order (highest weight
    // first).
    'hero'        => HeroSection::current(),
    'heroBanners' => app(BannerRotationService::class)->carouselForZone('home-hero', 4),
]))->name('home');

/*
|--------------------------------------------------------------------------
| Contact band: "Ver mapa"
|--------------------------------------------------------------------------
|
| The public <main> may not link outside the site and nothing on the home opens
| a new tab (PublicArtboardParityTest, PublicHeroCarouselTest), so the outbound
| jump to the map lives in a same-tab redirect with an internal href.
|
*/
Route::get('/contacto/mapa', static fn () => redirect()->away(
    'https://www.google.com/maps/search/?api=1&query='
        . rawurlencode('AV JOSE MATIAS MANZANILLA NRO 421 URB SAN MIGUEL Ica Ica Peru'),
))->name('contact.map');

/*
|--------------------------------------------------------------------------
| Institutional site (gob.pe)
|--------------------------------------------------------------------------
|
| «Conoce más» of the home points here. Same reason as the map: the public
| <main> may not carry an external URL, so the jump outside the site is a
| same-tab redirect behind an internal path.
|
*/
Route::get('/institucional/sitio-oficial', static fn () => redirect()->away(
    'https://www.gob.pe/servicio-de-administracion-tributaria-de-ica-sat-ica',
))->name('institutional.site');

/*
|--------------------------------------------------------------------------
| Public news listing and detail (articles module read side)
|--------------------------------------------------------------------------
|
| Same publication contract as the other public modules: only rows with
| `status = published` and a non-future `published_at` ever reach a public
| page. The index is paginated server side (six cards per page) and the
| detail addresses an article by its unique, non-editable slug.
|
*/
Route::get('/noticias', static function () {
    $articles = Article::query()
        ->where('status', 'published')
        ->whereNotNull('published_at')
        ->where('published_at', '<=', now())
        ->orderByDesc('published_at')
        ->orderBy('id')
        ->with('category')
        ->paginate(6);

    return view('news.index', ['articles' => $articles]);
})->name('noticias.index');

Route::get('/noticias/{article:slug}', static function (Article $article) {
    abort_unless(
        $article->status === 'published'
            && $article->published_at !== null
            && $article->published_at->lte(now()),
        404,
    );

    $related = Article::query()
        ->where('status', 'published')
        ->whereNotNull('published_at')
        ->where('published_at', '<=', now())
        ->whereKeyNot($article->getKey())
        ->orderByDesc('published_at')
        ->limit(2)
        ->with('category')
        ->get();

    return view('news.show', ['article' => $article, 'related' => $related]);
})->name('noticias.show');

/*
|--------------------------------------------------------------------------
| Debt consultation (design/consulta-deudas/02-asistente-pasos.html)
|--------------------------------------------------------------------------
|
| The steps and the field behaviour (the arbitrios concept appears only for
| Arbitrios) live in the bundled script, never inline, because the public
| layout runs a nonce CSP. The POST asks the institution's BiPay service;
| without BIPAY_BASE_URL, BIPAY_USERNAME and BIPAY_PASSWORD the last step says
| the service is not available and offers the in-person alternative.
|
*/
Route::get('/consulta-deudas', [DeudasController::class, 'index'])->name('deudas.index');

Route::post('/consulta-deudas', [DeudasController::class, 'consultar'])
    ->middleware(AdvancedRateLimit::class . ':deudas')
    ->name('deudas.consultar');

/*
|--------------------------------------------------------------------------
| Public organizational chart (S9)
|--------------------------------------------------------------------------
|
| Server-rendered read-only tree: OrgChartService already hides unpublished
| units and every descendant of an unpublished ancestor, so the template only
| renders what it receives. No JavaScript is involved in this page.
|
*/
Route::get('/organigrama', static fn () => view('org-chart.public', [
    'units' => app(OrgChartService::class)->tree(),
]))->name('organigrama.public');

/*
|--------------------------------------------------------------------------
| Public "Quiénes Somos" pages (S10)
|--------------------------------------------------------------------------
|
| Server-rendered institutional pages. Every query is gated by the `published`
| scope, so no draft title, body or file ever reaches a public document, and
| every filter is a bound parameter taken from the query string (no JS).
|
* `/quienes-somos` — the four canonical sections plus the directive team
|   (published top-level OrgUnit heads: name, position and photo only).
| * `/transparencia` — the editable disclosure block and the published items.
| * `/normativa` — published legal documents grouped by type, filterable with
|   `?type=` (an unknown value falls back to the full listing).
|
*/
Route::get('/quienes-somos', static function () {
    $pages = AboutPage::query()
        ->published()
        ->get()
        ->keyBy(static fn (AboutPage $page): string => (string) $page->key);

    $heads = [];

    foreach (app(OrgChartService::class)->tree() as $unit) {
        $headTitle = $unit['head_title'] ?? null;

        if (is_string($headTitle) && $headTitle !== '') {
            $heads[] = $unit;
        }
    }

    return view('about.show', [
        'pages' => $pages,
        'heads' => $heads,
    ]);
})->name('about.public');

Route::get('/transparencia', static function () {
    $disclosure = AboutPage::query()
        ->published()
        ->where('key', AboutPage::TRANSPARENCY_KEY)
        ->first();

    return view('about.transparencia', [
        'disclosure' => $disclosure,
        'items'      => TransparencyItem::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderBy('title')
            ->get(),
    ]);
})->name('transparencia.public');

Route::get('/normativa', static function (Request $request) {
    $requested = $request->query('type');
    $type      = is_string($requested) && array_key_exists($requested, LegalDocument::TYPE_LABELS)
        ? $requested
        : null;

    $query = LegalDocument::query()
        ->published()
        ->orderByDesc('published_at')
        ->orderBy('title');

    if ($type !== null) {
        $query->where('document_type', $type);
    }

    return view('about.normativa', [
        'documents'    => $query->get()->groupBy('document_type'),
        'types'        => LegalDocument::TYPE_LABELS,
        'selectedType' => $type,
    ]);
})->name('normativa.public');

/*
|--------------------------------------------------------------------------
| Two factor authentication (S2)
|--------------------------------------------------------------------------
|
| Only the 2FA screens are reachable with a pending challenge; the admin panel
| itself is guarded by App\Http\Middleware\RequireTwoFactor.
|
*/
Route::middleware('auth')->group(static function (): void {
    Route::get('/two-factor/setup', [TwoFactorSetupController::class, 'show'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorSetupController::class, 'store'])->name('two-factor.enable');

    Route::get('/two-factor/challenge', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.verify');
});

/*
|--------------------------------------------------------------------------
| Admin panel - articles & media (S7)
|--------------------------------------------------------------------------
|
| Authenticated, per-user rate limited (S3) and restricted to the editorial
| roles. The 2FA requirement applies to the Filament panel only: editors reach
| this module with a single factor, by design of the approved role matrix.
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin'])])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');

        // Editor screen (S2): the role middleware keeps the press area in and
        // everyone else out; inside, authorship is decided in the controller
        // (read) and in UpdateArticleRequest (write) — `admin` and `editor`
        // both manage any article (S4 as amended by S10).
        Route::get('/articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
        Route::put('/articles/{article}', [ArticleController::class, 'update'])->name('articles.update');

        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    });

/*
|--------------------------------------------------------------------------
| Admin panel - categories of the news module (S3)
|--------------------------------------------------------------------------
|
| Categories are a tool of the news module, not a module of the press area:
| there is no entry of their own in the module bar and they are reached from
| the article tray, exactly like the home hero from the banners listing.
|
| The guard is the same as the rest of the area; inside, every action requires
| the `categories.manage` permission, which is what the role matrix has given
| the newsroom since the first seed and had no screen using it until now.
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin'])])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/categorias', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categorias', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categorias/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categorias/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categorias/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

/*
|--------------------------------------------------------------------------
| Admin panel - advertising/banners (S8)
|--------------------------------------------------------------------------
|
| Editorial roles only: the press area (`editor`) and the panel administrator
| (`admin`). The `publicidad` role keeps its permissions but no longer reaches
| the campaign workflow (S2).
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin'])])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
        Route::get('/banners/create', [BannerController::class, 'create'])->name('banners.create');
        Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
        Route::get('/banners/{banner}/edit', [BannerController::class, 'edit'])->name('banners.edit');
        Route::put('/banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
        Route::post('/banners/{banner}/publish', [BannerController::class, 'publish'])->name('banners.publish');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');
    });

/*
|--------------------------------------------------------------------------
| Admin panel - home hero / "banner principal" (S1)
|--------------------------------------------------------------------------
|
| Same guard as the rest of the press area. One screen instead of a CRUD: the
| hero is a single row and a single editorial decision, so there is no index,
| no creation and no deletion to expose.
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin'])])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/banner-principal', [HeroSectionController::class, 'edit'])->name('hero.edit');
        Route::put('/banner-principal', [HeroSectionController::class, 'update'])->name('hero.update');
    });

/*
|--------------------------------------------------------------------------
| Admin panel - organizational chart (S9)
|--------------------------------------------------------------------------
|
| Editorial roles only (same guard as the article module). `reorder` and
| `move` are declared before the parameterized routes so the literal paths
| always win; both are validated by their FormRequest and authorized again
| inside it.
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin'])])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/org-units', [OrgUnitController::class, 'index'])->name('org-units.index');
        Route::get('/org-units/create', [OrgUnitController::class, 'create'])->name('org-units.create');
        Route::post('/org-units/reorder', [OrgUnitController::class, 'reorder'])->name('org-units.reorder');
        Route::post('/org-units/move', [OrgUnitController::class, 'move'])->name('org-units.move');
        Route::post('/org-units', [OrgUnitController::class, 'store'])->name('org-units.store');
        Route::get('/org-units/{orgUnit}/edit', [OrgUnitController::class, 'edit'])->name('org-units.edit');
        Route::put('/org-units/{orgUnit}', [OrgUnitController::class, 'update'])->name('org-units.update');
        Route::delete('/org-units/{orgUnit}', [OrgUnitController::class, 'destroy'])->name('org-units.destroy');
    });

/*
|--------------------------------------------------------------------------
| Public banner tracking (S8) - anonymized
|--------------------------------------------------------------------------
|
| A public, unauthenticated endpoint because a visitor is anonymous by design.
| It only bumps the aggregate click counter: no per-visitor row, no log entry
| and no impression measurement (S1: only clicks count).
|
| The session/CSRF stack is removed on this route on purpose: the web group
| would otherwise answer the click redirect with `XSRF-TOKEN`/session cookies,
| and the tracking contract is explicitly cookie-free. Route model binding
| (SubstituteBindings) stays in place.
*/
$trackingWithoutSession = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
];

Route::get('/banners/{banner}/click', [BannerTrackingController::class, 'click'])
    ->withoutMiddleware($trackingWithoutSession)
    ->middleware(AdvancedRateLimit::class . ':banner_click')
    ->name('banners.click');
