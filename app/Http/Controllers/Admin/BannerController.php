<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBannerRequest;
use App\Http\Requests\UpdateBannerRequest;
use App\Models\Banner;
use App\Models\BannerZone;
use App\Services\SecureFileUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Admin banner CRUD (S8).
 *
 * Same discipline as the article module (S3): the listing only filters through
 * bound parameters and only sorts on whitelisted columns, so no client value is
 * ever interpolated into SQL. Every write goes through a FormRequest, the image
 * through App\Services\SecureFileUpload (strict MIME/magic-byte checks + WebP
 * re-encoding) and the model is audited (S2).
 */
class BannerController extends Controller
{
    /**
     * Statuses the editorial workflow accepts.
     *
     * @var array<int, string>
     */
    public const STATUSES = ['draft', 'published', 'expired', 'archived'];

    /**
     * Columns the listing may be ordered by.
     *
     * @var array<int, string>
     */
    private const SORTABLE = ['title', 'status', 'weight', 'starts_at', 'ends_at', 'impressions', 'clicks', 'created_at', 'updated_at'];

    private const DEFAULT_PER_PAGE = 15;

    private const MAX_PER_PAGE = 100;

    public function __construct(private readonly SecureFileUpload $uploads) {}

    /**
     * Paginated, searchable banner listing.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $search = \is_string($search) ? \trim($search) : '';

        $query = Banner::query()->with('zone');

        if ($search !== '') {
            // Bound parameter: the payload is data, never SQL.
            $query->where(static function ($query) use ($search): void {
                $query->where('title', 'like', '%' . $search . '%')
                    ->orWhere('alt_text', 'like', '%' . $search . '%')
                    ->orWhere('link_url', 'like', '%' . $search . '%');
            });
        }

        $query->orderBy($this->sortColumn($request), $this->sortDirection($request));

        $banners = $query->paginate($this->perPage($request))->withQueryString();

        return \view('admin.banners.index', [
            'banners'   => $banners,
            'search'    => $search,
            'sort'      => $this->sortColumn($request),
            'direction' => \strtoupper($this->sortDirection($request)),
            'sortable'  => self::SORTABLE,
        ]);
    }

    /**
     * Creation form.
     */
    public function create(): View
    {
        return \view('admin.banners.create', [
            'zones'    => $this->zonesForForm(),
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * Store a new banner.
     */
    public function store(StoreBannerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        unset($data['image']);

        $data['is_clickable'] = $request->boolean('is_clickable');
        $data['weight']       = (int) ($data['weight'] ?? 1);
        $data['image_path']   = $this->storeImage($request->file('image'));

        $banner = Banner::create($data);

        return \redirect()
            ->route('admin.banners.index')
            ->with('status', "Banner «{$banner->title}» creado correctamente.");
    }

    /**
     * Edit form.
     */
    public function edit(Banner $banner): View
    {
        return \view('admin.banners.edit', [
            'banner'   => $banner,
            'zones'    => $this->zonesForForm(),
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * Update an existing banner.
     */
    public function update(UpdateBannerRequest $request, Banner $banner): RedirectResponse
    {
        $data = $request->validated();

        unset($data['image']);

        $data['is_clickable'] = $request->boolean('is_clickable');
        $data['weight']       = (int) ($data['weight'] ?? $banner->weight);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'));
        }

        $banner->update($data);

        return \redirect()
            ->route('admin.banners.index')
            ->with('status', "Banner «{$banner->title}» actualizado correctamente.");
    }

    /**
     * Soft delete a banner (history and audit trail stay recoverable).
     */
    public function destroy(Banner $banner): RedirectResponse
    {
        $title = $banner->title;

        $banner->delete();

        return \redirect()
            ->route('admin.banners.index')
            ->with('status', "Banner «{$title}» eliminado correctamente.");
    }

    /**
     * Process the upload through the hardened image pipeline.
     */
    private function storeImage(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw new HttpResponseException(
                \response()->json([
                    'message' => 'Los datos enviados no son válidos.',
                    'errors'  => ['image' => ['Debe seleccionar una imagen.']],
                ], 422),
            );
        }

        try {
            return $this->uploads->upload($file, 'public', 'banners');
        } catch (\InvalidArgumentException $e) {
            throw new HttpResponseException(
                \response()->json([
                    'message' => 'Los datos enviados no son válidos.',
                    'errors'  => ['image' => [$e->getMessage()]],
                ], 422),
            );
        }
    }

    /**
     * Zones available for the form, keyed by id.
     *
     * @return array<int, string>
     */
    private function zonesForForm(): array
    {
        $zones = [];

        foreach (BannerZone::query()->orderBy('name')->get(['id', 'name']) as $zone) {
            $zones[(int) $zone->getKey()] = $zone->name;
        }

        return $zones;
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
