<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreArticleRequest;
use App\Http\Requests\UpdateArticleRequest;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Services\SecureFileUpload;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Admin article CRUD (S7).
 *
 * Every input is validated/sanitized before it reaches the query builder or the
 * database (S3): the listing only filters through bound parameters and only
 * sorts on whitelisted columns, so no client value is ever interpolated into
 * SQL.
 */
class ArticleController extends Controller
{
    /**
     * Columns the listing may be ordered by.
     *
     * @var array<int, string>
     */
    private const SORTABLE = ['title', 'slug', 'status', 'published_at', 'created_at', 'updated_at'];

    /**
     * Spanish labels for the sortable columns shown in the listing.
     *
     * The submitted value stays the whitelisted column name; only the visible
     * text is translated, so the ordering contract does not change.
     *
     * @var array<string, string>
     */
    private const SORTABLE_LABELS = [
        'title'        => 'Título',
        'slug'         => 'Slug',
        'status'       => 'Estado',
        'published_at' => 'Fecha de publicación',
        'created_at'   => 'Fecha de creación',
        'updated_at'   => 'Última actualización',
    ];

    /**
     * Publishing workflow states (S7): the only accepted status filter values.
     *
     * @var array<int, string>
     */
    private const STATUSES = ['draft', 'published', 'archived'];

    /**
     * Statuses after which the slug never changes again (S3).
     *
     * @var array<int, string>
     */
    private const LOCKED_SLUG_STATUSES = ['published', 'archived'];

    private const DEFAULT_PER_PAGE = 9;

    private const MAX_PER_PAGE = 100;

    /**
     * The image pipeline is the shared one (real MIME + magic bytes + WebP
     * re-encoding), exactly as the banner and org chart uploads use it.
     */
    public function __construct(private readonly SecureFileUpload $uploads) {}

    /**
     * Paginated, searchable article listing.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $search = \is_string($search) ? \trim($search) : '';

        $query = Article::query()->with('category');

        if ($search !== '') {
            // Bound parameter: the payload is data, never SQL.
            $query->where(static function ($query) use ($search): void {
                $query->where('title', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%')
                    ->orWhere('excerpt', 'like', '%' . $search . '%');
            });
        }

        // Status filter from the listing chips: only the three workflow states
        // are accepted, anything else falls back to "all".
        $status = $request->query('status');
        $status = \is_string($status) && \in_array($status, self::STATUSES, true) ? $status : null;

        if ($status !== null) {
            $query->where('status', $status);
        }

        $query->orderBy($this->sortColumn($request), $this->sortDirection($request));

        $articles = $query->paginate($this->perPage($request))->withQueryString();

        // Chip counters: one grouped query aggregated in PHP. Counted over the
        // whole table so the chips always show the real totals, not the
        // filtered subset.
        $counts = ['draft' => 0, 'published' => 0, 'archived' => 0];

        Article::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->each(static function ($total, $key) use (&$counts): void {
                if (\array_key_exists((string) $key, $counts)) {
                    $counts[(string) $key] = (int) $total;
                }
            });

        return \view('admin.articles.index', [
            'articles'        => $articles,
            'search'          => $search,
            'sort'            => $this->sortColumn($request),
            'direction'       => \strtoupper($this->sortDirection($request)),
            'sortable'        => self::SORTABLE_LABELS,
            'status'          => $status,
            'counts'          => $counts,
            'categories'      => Category::query()->orderBy('name')->get(['id', 'name']),
            'editableIds'     => $this->editableIds($request, $articles->getCollection()),
            'articlesPayload' => $articles->getCollection()
                ->map(static fn (Article $article): array => [
                    'id'           => $article->id,
                    'title'        => $article->title,
                    'slug'         => $article->slug,
                    'status'       => $article->status,
                    'category'     => $article->category instanceof Category ? $article->category->name : null,
                    'published_at' => $article->published_at instanceof DateTimeInterface ? $article->published_at->toIso8601String() : null,
                ])
                ->all(),
        ]);
    }

    /**
     * Store a new article.
     */
    public function store(StoreArticleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // The upload is not a column: it is processed and becomes image_path.
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'));
        }

        $data['user_id'] = $request->user()->getKey();

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = \now();
        }

        $article = Article::create($data);

        return \redirect()
            ->route('admin.articles.index')
            ->with('status', "Artículo «{$article->title}» creado correctamente.");
    }

    /**
     * Editor screen of a single article (S2).
     */
    public function edit(Request $request, Article $article): View
    {
        $this->ensureCanEdit($request, $article);

        return \view('admin.articles.edit', [
            'article'    => $article,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'slugLocked' => self::slugIsLocked($article),
            'version'    => $article->audits()->where('event', 'updated')->count() + 1,
        ]);
    }

    /**
     * Update an existing article.
     *
     * Authorship is enforced by UpdateArticleRequest before any field is
     * validated (S4). Archiving is a status change, never a delete (S6), and a
     * slug submitted for an article that was already published is discarded
     * instead of stored (S3).
     */
    public function update(UpdateArticleRequest $request, Article $article): RedirectResponse
    {
        $data = $request->validated();

        unset($data['image']);

        if (self::slugIsLocked($article)) {
            unset($data['slug']);
        }

        // Action bar and danger zone intents: "Guardar borrador" keeps the
        // article private and "Archivar artículo" takes it off the portal.
        if (($data['save_as'] ?? null) === 'draft') {
            $data['status'] = 'draft';
        }

        if ($request->boolean('archive')) {
            $data['status'] = 'archived';
        }

        if ($data['status'] === 'published' && $article->published_at === null && empty($data['published_at'])) {
            $data['published_at'] = \now();
        }

        // The publication date is the evidence the slug lock hangs on (S3):
        // once stored it is never cleared, and a date-only submission keeps the
        // stored time of day so saving does not truncate it to midnight.
        $submittedDate = $data['published_at'] ?? null;

        if ($article->published_at instanceof Carbon) {
            $data['published_at'] = $submittedDate === null || $submittedDate === ''
                ? $article->published_at
                : Carbon::parse($submittedDate)->setTime(
                    $article->published_at->hour,
                    $article->published_at->minute,
                );
        }

        unset($data['save_as'], $data['archive']);

        // The photograph is uploaded last, like the org chart does: a rejected
        // submission never leaves an orphan file behind (S5).
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'));
        }

        $article->update($data);

        return \redirect()
            ->route('admin.articles.index')
            ->with('status', "Artículo «{$article->title}» actualizado correctamente.");
    }

    /**
     * Authorship rule of the module.
     *
     * The press area is run by a single newsroom: `editor` (prensa) and
     * `admin` both edit any article. Product-owner decision of 2026-12-02
     * (S10), which supersedes the stricter `articles.own.edit` matrix entry:
     * the audit trail still records who saved each change.
     */
    public static function userCanEdit(?User $user, Article $article): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'editor']);
    }

    /**
     * A slug freezes after the first publication (S3).
     */
    public static function slugIsLocked(Article $article): bool
    {
        return \in_array($article->status, self::LOCKED_SLUG_STATUSES, true)
            || $article->published_at !== null;
    }

    /**
     * Refuse the editor screen to anyone outside the press area (S4, S10).
     */
    private function ensureCanEdit(Request $request, Article $article): void
    {
        $user = $request->user();

        \abort_unless($user instanceof User && self::userCanEdit($user, $article), 403);
    }

    /**
     * Store the featured photograph through the shared image pipeline (S5).
     *
     * The editor screens answer a full page form, so a rejected file comes back
     * as a validation error on `image` carrying the message of the pipeline,
     * not as a 422 JSON body.
     */
    private function storeImage(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages(['image' => ['Debe seleccionar una imagen válida.']]);
        }

        try {
            return $this->uploads->upload($file, 'public', 'articles');
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['image' => [$e->getMessage()]]);
        }
    }

    /**
     * Ids of the listed articles the current user may open in the editor (S8).
     *
     * @param Collection<int, Article> $articles
     *
     * @return array<int, int>
     */
    private function editableIds(Request $request, Collection $articles): array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return [];
        }

        return $articles
            ->filter(static fn (Article $article): bool => self::userCanEdit($user, $article))
            ->map(static fn (Article $article): int => (int) $article->getKey())
            ->values()
            ->all();
    }

    /**
     * Whitelisted sort column; anything else falls back to the newest first.
     */
    private function sortColumn(Request $request): string
    {
        return $this->sortParts($request)[0];
    }

    /**
     * Whitelisted sort direction.
     */
    private function sortDirection(Request $request): string
    {
        return $this->sortParts($request)[1];
    }

    /**
     * Parse the ordering request into a whitelisted [column, direction] pair.
     *
     * Two accepted shapes, both validated against the whitelist:
     *  - `sort=title&direction=asc` (the original listing API)
     *  - `sort=title:asc` (the single-select control of the admin toolbar)
     * Anything else falls back to newest first.
     *
     * @return array{0: string, 1: string}
     */
    private function sortParts(Request $request): array
    {
        $sort      = $request->query('sort');
        $direction = $request->query('direction');

        // Combined form: "column:direction".
        if (\is_string($sort) && \str_contains($sort, ':')) {
            [$sort, $direction] = \explode(':', $sort, 2) + [1 => null];
        }

        $column = \is_string($sort) && \in_array($sort, self::SORTABLE, true) ? $sort : 'created_at';
        $order  = \is_string($direction) && \strtoupper($direction) === 'ASC' ? 'asc' : 'desc';

        return [$column, $order];
    }

    /**
     * Sanitized page size: non numeric or out of range values use the default.
     */
    private function perPage(Request $request): int
    {
        $perPage = \filter_var($request->query('per_page'), FILTER_VALIDATE_INT);

        if ($perPage === false || $perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            return self::DEFAULT_PER_PAGE;
        }

        return $perPage;
    }
}
