<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreArticleRequest;
use App\Models\Article;
use App\Models\Category;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
     * Publishing workflow states (S7): the only accepted status filter values.
     *
     * @var array<int, string>
     */
    private const STATUSES = ['draft', 'published', 'archived'];

    private const DEFAULT_PER_PAGE = 9;

    private const MAX_PER_PAGE = 100;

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
            'sortable'        => self::SORTABLE,
            'status'          => $status,
            'counts'          => $counts,
            'categories'      => Category::query()->orderBy('name')->get(['id', 'name']),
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
