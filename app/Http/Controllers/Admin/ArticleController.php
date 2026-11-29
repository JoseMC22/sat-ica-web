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

    private const DEFAULT_PER_PAGE = 15;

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

        $query->orderBy($this->sortColumn($request), $this->sortDirection($request));

        $articles = $query->paginate($this->perPage($request))->withQueryString();

        return \view('admin.articles.index', [
            'articles'        => $articles,
            'search'          => $search,
            'sort'            => $this->sortColumn($request),
            'direction'       => \strtoupper($this->sortDirection($request)),
            'sortable'        => self::SORTABLE,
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
        $sort = $request->query('sort');

        return \is_string($sort) && \in_array($sort, self::SORTABLE, true) ? $sort : 'created_at';
    }

    /**
     * Whitelisted sort direction.
     */
    private function sortDirection(Request $request): string
    {
        $direction = $request->query('direction');

        return \is_string($direction) && \strtoupper($direction) === 'ASC' ? 'asc' : 'desc';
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
