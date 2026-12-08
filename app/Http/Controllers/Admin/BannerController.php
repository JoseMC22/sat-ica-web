<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBannerRequest;
use App\Http\Requests\UpdateBannerRequest;
use App\Models\Banner;
use App\Models\BannerZone;
use App\Models\HeroSection;
use App\Services\SecureFileUpload;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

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
     * Spanish label of each stored status, shared by the form select.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'draft'     => 'Borrador',
        'published' => 'Publicado',
        'expired'   => 'Vencido',
        'archived'  => 'Archivado',
    ];

    /**
     * State label and pill class per effective banner state.
     *
     * @var array<string, string>
     */
    private const STATE_LABELS = [
        'published' => 'Publicado',
        'draft'     => 'Borrador',
        'expired'   => 'Vencido',
        'archived'  => 'Archivado',
    ];

    /**
     * @var array<string, string>
     */
    private const STATE_CLASSES = [
        'published' => 'b-pub',
        'draft'     => 'b-draft',
        'expired'   => 'b-exp',
        'archived'  => 'b-arch',
    ];

    public function __construct(private readonly SecureFileUpload $uploads) {}

    /**
     * Banner listing grouped by advertising zone.
     *
     * This screen implements design/sat-ica-admin-banners/02-por-zona.html: one
     * section per zone with its size, how many banners it holds and the rotation
     * weights that are live right now, and one card per banner with its
     * effective state, its window, its click count and its actions.
     *
     * Column sorting and pagination are gone on purpose: grouping by zone is the
     * navigation now and a zone holds a handful of banners. The search term
     * still narrows the whole page, and a zone without matches disappears so the
     * result stays readable.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $search = \is_string($search) ? \trim($search) : '';

        $banners = Banner::query()
            ->with('zone')
            ->when($search !== '', static function ($query) use ($search): void {
                // Bound parameter: the payload is data, never SQL.
                $query->where(static function ($query) use ($search): void {
                    $query->where('title', 'like', '%' . $search . '%')
                        ->orWhere('alt_text', 'like', '%' . $search . '%')
                        ->orWhere('link_url', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('title')
            ->get();

        $zones = BannerZone::query()
            ->orderBy('name')
            ->get(['id', 'name', 'key', 'width', 'height']);

        $now    = \now();
        $byZone = $banners->groupBy(static fn (Banner $banner): int => (int) ($banner->banner_zone_id ?? 0));

        $sections = [];

        foreach ($zones as $zone) {
            $zoneBanners = $byZone->get((int) $zone->getKey(), \collect());

            // With a search term only the zones that matched are shown.
            if ($search !== '' && $zoneBanners->isEmpty()) {
                continue;
            }

            $sections[] = $this->zoneSection($zone, $zoneBanners, $now);
        }

        $unzoned = $byZone->get(0, \collect());

        if ($unzoned->isNotEmpty()) {
            $sections[] = $this->zoneSection(null, $unzoned, $now);
        }

        return \view('admin.banners.index', [
            'sections'   => $sections,
            'zonesTotal' => $zones->count(),
            'counts'     => $this->stateCounts($banners, $now),
            'search'     => $search,
            // The hero is the first slide of the portada carousel: same module,
            // one screen less to find it (S3 of the hero round).
            'hero' => HeroSection::current(),
        ]);
    }

    /**
     * Creation form.
     */
    public function create(Request $request): View
    {
        return \view('admin.banners.create', [
            'zones'          => $this->zonesForForm(),
            'statuses'       => self::STATUSES,
            'selectedZoneId' => $this->selectedZoneId($request),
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
            'banner'         => $banner,
            'zones'          => $this->zonesForForm(),
            'statuses'       => self::STATUSES,
            'selectedZoneId' => null,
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
     * Publish a draft straight from the listing.
     *
     * Only a draft moves: an archived or already expired banner is part of the
     * institutional record and is reopened from the edit screen, so this action
     * never edits the stored state of anything else.
     */
    public function publish(Banner $banner): RedirectResponse
    {
        if ($banner->status !== 'draft') {
            return \redirect()
                ->route('admin.banners.index')
                ->with('error', "El banner «{$banner->title}» no está en borrador.");
        }

        $banner->update(['status' => 'published']);

        return \redirect()
            ->route('admin.banners.index')
            ->with('status', "Banner «{$banner->title}» publicado.");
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
     * Zone preselected by the "create a banner for this zone" action.
     */
    private function selectedZoneId(Request $request): ?int
    {
        $zone = \filter_var($request->query('zone'), FILTER_VALIDATE_INT);

        if ($zone === false || $zone < 1) {
            return null;
        }

        return BannerZone::query()->whereKey($zone)->exists() ? $zone : null;
    }

    /**
     * One zone section: its heading data and the cards of its banners.
     *
     * @param Collection<int, Banner> $banners
     *
     * @return array<string, mixed>
     */
    private function zoneSection(?BannerZone $zone, Collection $banners, CarbonInterface $now): array
    {
        $active = $banners->filter(static fn (Banner $banner): bool => self::isLive($banner, $now));

        $cards = $banners
            ->sort(static fn (Banner $a, Banner $b): int => [
                self::stateRank($a, $now),
                $a->ends_at?->getTimestamp() ?? PHP_INT_MAX,
                $a->title,
            ] <=> [
                self::stateRank($b, $now),
                $b->ends_at?->getTimestamp() ?? PHP_INT_MAX,
                $b->title,
            ])
            ->map(fn (Banner $banner): array => $this->card($banner, $now))
            ->values()
            ->all();

        $total = $banners->count();
        $live  = $active->count();

        return [
            'id'   => $zone instanceof BannerZone ? 'z-' . $zone->key : 'z-sin-zona',
            'name' => $zone instanceof BannerZone ? $zone->name : 'Sin zona asignada',
            'zone' => $zone,
            'size' => $zone instanceof BannerZone && $zone->width !== null && $zone->height !== null
                ? $zone->width . ' × ' . $zone->height
                : null,
            'meta'  => \sprintf('%d %s · %d %s', $total, $total === 1 ? 'banner' : 'banners', $live, $live === 1 ? 'activo' : 'activos'),
            'order' => match (true) {
                $total === 0 => 'Zona sin uso',
                $live === 0  => 'Sin pauta vigente',
                default      => $this->rotationLabel($active),
            },
            'cards' => $cards,
        ];
    }

    /**
     * Card data of one banner: effective state, window, metrics and actions.
     *
     * The count of clicks is the only performance figure (S1): impressions are
     * not measured, so there is no CTR to derive either.
     *
     * @return array<string, mixed>
     */
    private function card(Banner $banner, CarbonInterface $now): array
    {
        $state  = self::effectiveState($banner, $now);
        $clicks = (int) $banner->clicks;

        return [
            'banner'  => $banner,
            'state'   => $state,
            'label'   => self::STATE_LABELS[$state] ?? $state,
            'badge'   => self::STATE_CLASSES[$state] ?? 'b-arch',
            'expired' => $state === 'expired',
            // The tray shows the real creative; the gradient placeholder is
            // only for a banner whose file is gone.
            'imageUrl'   => $this->imageUrl($banner),
            'window'     => $this->windowLabel($banner),
            'hasClicks'  => $clicks > 0,
            'clicks'     => \number_format($clicks, 0, ',', ' '),
            'canPublish' => $banner->status === 'draft',
        ];
    }

    /**
     * Public URL of the creative, or null when the file is missing.
     */
    private function imageUrl(Banner $banner): ?string
    {
        $path = $banner->image_path;

        if (! \is_string($path) || $path === '') {
            return null;
        }

        return Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null;
    }

    /**
     * Header counters by effective state. Archived banners are left out of the
     * headline on purpose: they are the record, not the workload.
     *
     * @param Collection<int, Banner> $banners
     *
     * @return array{published: int, draft: int, expired: int}
     */
    private function stateCounts(Collection $banners, CarbonInterface $now): array
    {
        $counts = ['published' => 0, 'draft' => 0, 'expired' => 0];

        foreach ($banners as $banner) {
            $state = self::effectiveState($banner, $now);

            if (isset($counts[$state])) {
                $counts[$state]++;
            }
        }

        return $counts;
    }

    /**
     * A banner is live when it is published and the clock is inside its window.
     */
    private static function isLive(Banner $banner, CarbonInterface $now): bool
    {
        if ($banner->status !== 'published') {
            return false;
        }

        if ($banner->starts_at instanceof \DateTimeInterface && $banner->starts_at->greaterThan($now)) {
            return false;
        }

        return ! ($banner->ends_at instanceof \DateTimeInterface && $banner->ends_at->lessThan($now));
    }

    /**
     * Effective state of a banner.
     *
     * The daily `banners:expire` command can lag behind the clock, so the end
     * date wins over the stored status: a published banner whose window closed
     * reads as expired the moment the page is opened.
     */
    private static function effectiveState(Banner $banner, CarbonInterface $now): string
    {
        if ($banner->status === 'archived' || $banner->status === 'expired') {
            return $banner->status;
        }

        if ($banner->status === 'published'
            && $banner->ends_at instanceof \DateTimeInterface
            && $banner->ends_at->lessThan($now)) {
            return 'expired';
        }

        return $banner->status;
    }

    /**
     * Order inside a zone: what is live first, then drafts, then what expired.
     */
    private static function stateRank(Banner $banner, CarbonInterface $now): int
    {
        return match (self::effectiveState($banner, $now)) {
            'published' => 0,
            'draft'     => 1,
            'expired'   => 2,
            default     => 3,
        };
    }

    /**
     * Rotation summary of the live banners: the weights the service draws from.
     *
     * @param Collection<int, Banner> $active
     */
    private function rotationLabel(Collection $active): string
    {
        $weights = $active
            ->map(static fn (Banner $banner): int => \max(1, \min(100, (int) $banner->weight)))
            ->values()
            ->all();

        if (\count($weights) === 1) {
            return 'Rota por peso (' . $weights[0] . ')';
        }

        $last = \array_pop($weights);

        return 'Rota por peso (' . \implode(', ', $weights) . ' y ' . $last . ')';
    }

    /**
     * Scheduling window, artboard format: "01 ene → 31 ene".
     */
    private function windowLabel(Banner $banner): string
    {
        $start = $this->dayLabel($banner->starts_at);
        $end   = $this->dayLabel($banner->ends_at);

        if ($start !== null && $end !== null) {
            return $start . ' → ' . $end;
        }

        if ($start !== null) {
            return 'Desde ' . $start;
        }

        if ($end !== null) {
            return 'Hasta ' . $end;
        }

        return 'Sin vigencia definida';
    }

    /**
     * Day and month in Spanish. Carbon's short month carries a trailing period
     * ("ene.") that the design does not print, so it is dropped here.
     */
    private function dayLabel(?\DateTimeInterface $value): ?string
    {
        if (! $value instanceof \DateTimeInterface) {
            return null;
        }

        $label = Carbon::instance($value)->locale('es')->translatedFormat('d M');

        return \str_replace('.', '', $label);
    }
}
