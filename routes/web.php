<?php

declare(strict_types=1);

use App\Http\Controllers\About\AboutPageController;
use App\Http\Controllers\About\LegalDocumentController;
use App\Http\Controllers\About\TransparencyItemController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\OrgUnitController;
use App\Http\Controllers\BannerTrackingController;
use App\Http\Controllers\TwoFactor\TwoFactorChallengeController;
use App\Http\Controllers\TwoFactor\TwoFactorSetupController;
use App\Http\Middleware\AdvancedRateLimit;
use App\Models\AboutPage;
use App\Models\Article;
use App\Models\LegalDocument;
use App\Models\TransparencyItem;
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
]))->name('home');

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
| Admin panel - advertising/banners (S8)
|--------------------------------------------------------------------------
|
| Same guards as the article module, with the `publicidad` role allowed to run
| the campaign workflow (S2 role matrix).
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin', 'publicidad'])])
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
| Admin panel - "Quiénes Somos" (S10)
|--------------------------------------------------------------------------
|
| Editorial roles only (same guard as the article module): the pages, the
| normativa and the transparency portal share one module because they are the
| same institutional-content workflow. Every write is validated by a
| FormRequest, documents go through SecureFileUpload::uploadDocument() and the
| models are audited (S2).
|
*/
Route::middleware(['auth', 'admin.rate', RoleMiddleware::using(['editor', 'admin'])])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/about-pages', [AboutPageController::class, 'index'])->name('about-pages.index');
        Route::get('/about-pages/create', [AboutPageController::class, 'create'])->name('about-pages.create');
        Route::post('/about-pages', [AboutPageController::class, 'store'])->name('about-pages.store');
        Route::get('/about-pages/{aboutPage}/edit', [AboutPageController::class, 'edit'])->name('about-pages.edit');
        Route::put('/about-pages/{aboutPage}', [AboutPageController::class, 'update'])->name('about-pages.update');
        Route::delete('/about-pages/{aboutPage}', [AboutPageController::class, 'destroy'])->name('about-pages.destroy');

        Route::get('/legal-documents', [LegalDocumentController::class, 'index'])->name('legal-documents.index');
        Route::get('/legal-documents/create', [LegalDocumentController::class, 'create'])->name('legal-documents.create');
        Route::post('/legal-documents', [LegalDocumentController::class, 'store'])->name('legal-documents.store');
        Route::get('/legal-documents/{legalDocument}/edit', [LegalDocumentController::class, 'edit'])->name('legal-documents.edit');
        Route::put('/legal-documents/{legalDocument}', [LegalDocumentController::class, 'update'])->name('legal-documents.update');
        Route::delete('/legal-documents/{legalDocument}', [LegalDocumentController::class, 'destroy'])->name('legal-documents.destroy');

        Route::get('/transparency-items', [TransparencyItemController::class, 'index'])->name('transparency-items.index');
        Route::get('/transparency-items/create', [TransparencyItemController::class, 'create'])->name('transparency-items.create');
        Route::post('/transparency-items', [TransparencyItemController::class, 'store'])->name('transparency-items.store');
        Route::get('/transparency-items/{transparencyItem}/edit', [TransparencyItemController::class, 'edit'])->name('transparency-items.edit');
        Route::put('/transparency-items/{transparencyItem}', [TransparencyItemController::class, 'update'])->name('transparency-items.update');
        Route::delete('/transparency-items/{transparencyItem}', [TransparencyItemController::class, 'destroy'])->name('transparency-items.destroy');
    });

/*
|--------------------------------------------------------------------------
| Public banner tracking (S8) - anonymized
|--------------------------------------------------------------------------
|
| Public, unauthenticated endpoints because a visitor is anonymous by design.
| They only bump an aggregate counter: no per-visitor row and no log entry.
|
| The session/CSRF stack is removed on these two routes on purpose: the web
| group would otherwise answer the impression pixel and the click redirect
| with `XSRF-TOKEN`/session cookies, and the tracking contract is explicitly
| cookie-free. Route model binding (SubstituteBindings) stays in place.
*/
$trackingWithoutSession = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
];

Route::get('/banners/{banner}/img', [BannerTrackingController::class, 'impress'])
    ->withoutMiddleware($trackingWithoutSession)
    ->name('banners.impress');
Route::get('/banners/{banner}/click', [BannerTrackingController::class, 'click'])
    ->withoutMiddleware($trackingWithoutSession)
    ->middleware(AdvancedRateLimit::class . ':banner_click')
    ->name('banners.click');
