<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Banner;
use App\Models\BannerZone;
use App\Models\Category;
use App\Models\OrgUnit;
use App\Models\User;
use App\Services\OrgChartService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo content for a local review of the public portal (odd/tasks/public-banners-demo-content.md).
 *
 * Not registered in DatabaseSeeder on purpose: production must not receive
 * invented news, banners or org-chart units. Run it by hand:
 *
 *     php artisan db:seed --class=DemoContentSeeder
 *
 * Everything here is idempotent (`firstOrCreate` keyed by the natural key) and
 * the images are generated with GD on the first run, so re-running never
 * duplicates rows nor overwrites edited content.
 */
class DemoContentSeeder extends Seeder
{
    /**
     * Banner of each zone: palette from the institutional brand and the public
     * page the click lands on.
     *
     * @var array<int, array{zone: string, title: string, alt: string, letters: string, colors: array{0: string, 1: string}, link: string, weight: int}>
     */
    private const BANNERS = [
        [
            'zone'    => 'home-hero',
            'title'   => 'Campaña de regularización tributaria 2026',
            'alt'     => 'Campaña de regularización tributaria 2026 del SAT Ica',
            'letters' => 'regularizacion-2026',
            'colors'  => ['#0d1f4d', '#24479e'],
            'link'    => '/noticias',
            'weight'  => 10,
        ],
        [
            'zone'    => 'home-band',
            'title'   => 'Declara en línea y evita colas',
            'alt'     => 'Declara en línea desde el portal del SAT Ica',
            'letters' => 'declara-en-linea',
            'colors'  => ['#12431f', '#1f7a3a'],
            'link'    => '/transparencia',
            'weight'  => 6,
        ],
        [
            'zone'    => 'news-sidebar',
            'title'   => 'Fraccionamiento de deudas: requisitos y plazos',
            'alt'     => 'Fraccionamiento de deudas tributarias: requisitos y plazos',
            'letters' => 'fraccionamiento',
            'colors'  => ['#4a1020', '#a3242f'],
            'link'    => '/noticias',
            'weight'  => 4,
        ],
        [
            'zone'    => 'transparency-foot',
            'title'   => 'Portal de transparencia del SAT Ica',
            'alt'     => 'Portal de transparencia del SAT Ica',
            'letters' => 'portal-transparencia',
            'colors'  => ['#1b2a45', '#3c5b96'],
            'link'    => '/transparencia',
            'weight'  => 5,
        ],
    ];

    /**
     * Institutional structure: the root intendencia and its four gerencias.
     *
     * @var array{name: string, slug: string, head_title: string, head_name: string, email: string, children: array<int, array{name: string, slug: string, head_title: string, head_name: string, email: string}>}
     */
    private const ORG_CHART = [
        'name'       => 'Intendencia de Administración Tributaria',
        'slug'       => 'intendencia',
        'head_title' => 'Intendente de Administración Tributaria',
        'head_name'  => 'Ana Quispe Ramos',
        'email'      => 'intendencia@sat-ica.gob.pe',
        'children'   => [
            [
                'name'       => 'Gerencia de Recaudación',
                'slug'       => 'gerencia-recaudacion',
                'head_title' => 'Gerente de Recaudación',
                'head_name'  => 'Luis Campos Díaz',
                'email'      => 'recaudacion@sat-ica.gob.pe',
            ],
            [
                'name'       => 'Gerencia de Fiscalización Tributaria',
                'slug'       => 'gerencia-fiscalizacion',
                'head_title' => 'Gerente de Fiscalización Tributaria',
                'head_name'  => 'María Elena Torres Vega',
                'email'      => 'fiscalizacion@sat-ica.gob.pe',
            ],
            [
                'name'       => 'Gerencia de Atención al Contribuyente',
                'slug'       => 'gerencia-atencion',
                'head_title' => 'Gerente de Atención al Contribuyente',
                'head_name'  => 'Jorge Salas Paredes',
                'email'      => 'atencion@sat-ica.gob.pe',
            ],
            [
                'name'       => 'Gerencia de Administración y Finanzas',
                'slug'       => 'gerencia-administracion',
                'head_title' => 'Gerente de Administración y Finanzas',
                'head_name'  => 'Rosa Huamán Ccahuana',
                'email'      => 'administracion@sat-ica.gob.pe',
            ],
        ],
    ];

    /**
     * @var array<int, array{title: string, slug: string, category: string, days: int, excerpt: string, content: string}>
     */
    private const ARTICLES = [
        [
            'title'    => 'Calendario tributario de diciembre 2026: vencimientos del régimen general',
            'slug'     => 'calendario-tributario-diciembre-2026',
            'category' => 'Tributario',
            'days'     => 1,
            'excerpt'  => 'El cronograma oficial de obligaciones mensuales del régimen general y del RUS para el último mes del año.',
            'content'  => "La Intendencia de Administración Tributaria de Ica publica el cronograma de vencimientos de diciembre de 2026 para los contribuyentes del régimen general, del régimen especial y del régimen único simplificado.\n\nLas obligaciones mensuales se declaran según el último dígito del RUC, con plazos escalonados durante la primera quincena. El pago fuera de plazo genera intereses moratorios desde el día siguiente al vencimiento.\n\nLa declaración puede presentarse en línea desde el portal institucional o en las agencias de la red bancaria autorizada. La atención presencial en las oficinas del SAT Ica se mantiene de lunes a viernes de 8:00 a 16:30 horas.",
        ],
        [
            'title'    => 'SAT Ica amplía la atención al contribuyente en horario extendido',
            'slug'     => 'sat-ica-amplia-horario-extendido',
            'category' => 'Institucional',
            'days'     => 4,
            'excerpt'  => 'Las oficinas atenderán hasta las 18:00 horas durante la campaña de regularización de deudas.',
            'content'  => "Durante la campaña de regularización tributaria, las oficinas de atención del SAT Ica amplían su horario de atención hasta las 18:00 horas de lunes a viernes.\n\nLa medida busca atender a los contribuyentes que no pueden acercarse en horario de oficina habitual. El trámite de fraccionamiento y la constancia de no adeudo son los servicios más solicitados.\n\nSe recomienda llevar el RUC activo, documento de identidad y el último comprobante de pago emitido por la entidad.",
        ],
        [
            'title'    => 'Nuevo módulo de declaración en línea para el Impuesto Predial',
            'slug'     => 'nuevo-modulo-declaracion-impuesto-predial',
            'category' => 'Tributario',
            'days'     => 7,
            'excerpt'  => 'La declaración jurada del Impuesto Predial ya puede presentarse sin papeles y con firma electrónica.',
            'content'  => "El módulo de declaración en línea del Impuesto Predial permite presentar la declaración jurada, adjuntar la documentación sustentatoria y obtener la liquidación en el mismo acto.\n\nEl sistema valida los datos del predio contra el registro catastral vigente y deja constancia de la fecha y hora de presentación. Las declaraciones anteriores al ejercicio en curso deben regularizarse de forma presencial.\n\nLa herramienta funciona sin instalar software adicional y respeta los controles de accesibilidad del portal institucional.",
        ],
        [
            'title'    => 'Campaña de orientación al contribuyente en los mercados de Ica',
            'slug'     => 'campana-orientacion-mercados-ica',
            'category' => 'Institucional',
            'days'     => 11,
            'excerpt'  => 'Brigadas informativas recorrerán los centros de abastos para explicar el RUC y las obligaciones del RUS.',
            'content'  => "La Gerencia de Atención al Contribuyente organiza brigadas informativas en los mercados de Ica para explicar la inscripción al RUC, las obligaciones del régimen único simplificado y los canales oficiales de pago.\n\nCada jornada incluye orientación personalizada, entrega de material informativo y constancia de participación para las asociaciones de comerciantes.\n\nEl cronograma completo se publica en el portal institucional y en las oficinas del SAT Ica.",
        ],
        [
            'title'    => 'Comunicado: canales oficiales de atención y alerta de suplantación',
            'slug'     => 'comunicado-canales-oficiales-alerta-suplantacion',
            'category' => 'Comunicados',
            'days'     => 15,
            'excerpt'  => 'El SAT Ica no solicita pagos por redes sociales ni transferencias a cuentas de terceros.',
            'content'  => "El SAT Ica informa que sus únicos canales oficiales de atención son las oficinas institucionales, el portal web y la red bancaria autorizada.\n\nNo se solicitan pagos por redes sociales, mensajería instantánea ni transferencias a cuentas a nombre de personas naturales. Ante cualquier comunicación sospechosa, la recomendación es verificar el número de documento de pago y reportarla.\n\nLas consultas sobre deudas y fraccionamientos se atienden únicamente en las oficinas y en el portal institucional.",
        ],
        [
            'title'    => 'Fraccionamiento de deudas tributarias: requisitos y plazos vigentes',
            'slug'     => 'fraccionamiento-deudas-requisitos-plazos',
            'category' => 'Tributario',
            'days'     => 21,
            'excerpt'  => 'Hasta doce cuotas mensuales para las deudas del ejercicio en curso, con evaluación de la capacidad de pago.',
            'content'  => "El fraccionamiento permite pagar deudas tributarias en cuotas mensuales de hasta doce meses, previa evaluación de la capacidad de pago declarada por el contribuyente.\n\nLos requisitos son el RUC activo, el documento de identidad y la relación de deudas emitida por el SAT Ica. La solicitud se evalúa en un plazo máximo de diez días hábiles.\n\nEl incumplimiento de dos cuotas consecutivas deja sin efecto el fraccionamiento y reactiva la cobranza de la deuda pendiente.",
        ],
    ];

    public function run(): void
    {
        // The zones are the unit every banner hangs from.
        $this->call(BannerZonesSeeder::class);

        $this->seedBanners();
        $this->seedOrgChart();
        $this->seedArticles();

        $this->command?->info('Contenido demostrativo listo: 4 banners, 5 unidades y 6 noticias.');
    }

    private function seedBanners(): void
    {
        $zones = BannerZone::query()->get()->keyBy('key');

        foreach (self::BANNERS as $banner) {
            $zone = $zones->get($banner['zone']);

            if (! $zone instanceof BannerZone) {
                continue;
            }

            $stored = Banner::query()->firstOrCreate(
                ['title' => $banner['title']],
                [
                    'banner_zone_id' => $zone->getKey(),
                    'alt_text'       => $banner['alt'],
                    'link_url'       => $banner['link'],
                    'is_clickable'   => true,
                    'image_path'     => $this->bannerImage($banner['letters'], $zone->width, $zone->height, $banner['colors']),
                    'weight'         => $banner['weight'],
                    'starts_at'      => Carbon::now()->subDay(),
                    'ends_at'        => Carbon::now()->addDays(90),
                    'status'         => 'published',
                ],
            );

            // Counters are aggregates and are not fillable: the demo metrics
            // only exist so the admin tray does not look empty.
            if ($stored->wasRecentlyCreated) {
                $stored->forceFill([
                    'impressions' => 12_480,
                    'clicks'      => 318,
                ])->save();
            }
        }
    }

    private function seedOrgChart(): void
    {
        $chart = \app(OrgChartService::class);

        $root = $this->orgUnit(self::ORG_CHART, null, $chart);

        foreach (self::ORG_CHART['children'] as $child) {
            $this->orgUnit($child, $root->getKey(), $chart);
        }
    }

    /**
     * @param array{name: string, slug: string, head_title: string, head_name: string, email: string} $unit
     */
    private function orgUnit(array $unit, ?int $parentId, OrgChartService $chart): OrgUnit
    {
        $created = OrgUnit::query()->firstOrCreate(
            ['name' => $unit['name']],
            [
                'parent_id'  => $parentId,
                'head_title' => $unit['head_title'],
                'head_name'  => $unit['head_name'],
                'photo_path' => $this->portrait($unit['slug'], $unit['head_name']),
                'email'      => $unit['email'],
                'phone'      => '(056) 234 567',
                'published'  => true,
                'order'      => $chart->appendPosition($parentId),
            ],
        );

        // `path` and `depth` are derived data: the service rebuilds the branch
        // once the row exists (same contract the admin controller uses).
        if ($created->wasRecentlyCreated) {
            $chart->move($created, $parentId);
        }

        return $created;
    }

    private function seedArticles(): void
    {
        $author = User::query()
            ->whereHas('roles', static fn ($query) => $query->where('name', 'editor'))
            ->orderBy('id')
            ->first();

        foreach (self::ARTICLES as $article) {
            $category = Category::query()->firstOrCreate(
                ['slug' => Str::slug($article['category'])],
                ['name' => $article['category']],
            );

            Article::query()->firstOrCreate(
                ['slug' => $article['slug']],
                [
                    'title'        => $article['title'],
                    'excerpt'      => $article['excerpt'],
                    'content'      => $article['content'],
                    'category_id'  => $category->getKey(),
                    'user_id'      => $author?->getKey(),
                    'status'       => 'published',
                    'published_at' => Carbon::now()->subDays($article['days'])->setTime(9, 30),
                ],
            );
        }
    }

    /**
     * Generate (once) the creative of a banner: brand gradient, a light
     * diagonal band, the institutional logo and the zone's accent rule.
     *
     * @param array{0: string, 1: string} $colors
     */
    private function bannerImage(string $letters, int $width, int $height, array $colors): string
    {
        $path     = "demo/banners/{$letters}.webp";
        $absolute = Storage::disk('public')->path($path);

        if (\is_file($absolute)) {
            return $path;
        }

        File::ensureDirectoryExists(\dirname($absolute));

        $image = \imagecreatetruecolor($width, $height);

        if (! $image instanceof \GdImage) {
            return $path;
        }

        [$from, $to] = \array_map($this->rgb(...), $colors);

        // Vertical gradient: one filled row per pixel of height.
        for ($y = 0; $y < $height; $y++) {
            $ratio = $height > 1 ? $y / ($height - 1) : 0.0;
            $color = \imagecolorallocate(
                $image,
                (int) \round($from[0] + ($to[0] - $from[0]) * $ratio),
                (int) \round($from[1] + ($to[1] - $from[1]) * $ratio),
                (int) \round($from[2] + ($to[2] - $from[2]) * $ratio),
            );

            \imagefilledrectangle($image, 0, $y, $width, $y, (int) $color);
        }

        // Light diagonal band on the right half.
        \imagealphablending($image, true);
        $band = \imagecolorallocatealpha($image, 255, 255, 255, 112);

        \imagefilledpolygon($image, [
            (int) \round($width * 0.66), 0,
            (int) \round($width * 0.88), 0,
            (int) \round($width * 0.68), $height,
            (int) \round($width * 0.46), $height,
        ], (int) $band);

        // Bottom rule and the institutional logo on the left.
        $accent = \imagecolorallocate($image, 214, 178, 94);

        \imagefilledrectangle($image, 0, $height - 6, $width, $height, (int) $accent);

        $logoPath = \public_path('sat_logo.jpeg');

        if (\is_file($logoPath)) {
            $logo = \imagecreatefromjpeg($logoPath);

            if ($logo instanceof \GdImage) {
                // Scale the mark against the short side: a 320x480 portrait
                // and a 1280x320 strip then carry the same visual weight.
                $shortSide  = \min($width, $height);
                $logoHeight = \max(28, (int) \round($shortSide * 0.30));
                $logoWidth  = \max(28, (int) \round($logoHeight * (\imagesx($logo) / \max(1, \imagesy($logo)))));
                $padding    = \max(16, (int) \round($shortSide * 0.11));

                \imagecopyresampled($image, $logo, $padding, $padding, 0, 0, $logoWidth, $logoHeight, \imagesx($logo), \imagesy($logo));

                \imagedestroy($logo);
            }
        }

        \imagewebp($image, $absolute, 85);
        \imagedestroy($image);

        return $path;
    }

    /**
     * Generate (once) a generic portrait for an org-chart unit: brand gradient
     * plus a neutral silhouette, so the page shows a photo slot filled without
     * inventing a real person's picture.
     */
    private function portrait(string $slug, string $name): string
    {
        $path     = "demo/org-units/{$slug}.webp";
        $absolute = Storage::disk('public')->path($path);

        if (\is_file($absolute)) {
            return $path;
        }

        File::ensureDirectoryExists(\dirname($absolute));

        $size  = 640;
        $image = \imagecreatetruecolor($size, $size);

        if (! $image instanceof \GdImage) {
            return $path;
        }

        // Neutral background derived from the slug, so every portrait differs.
        $seed = \crc32($slug);
        $base = 190 + ($seed % 35);

        for ($y = 0; $y < $size; $y++) {
            $ratio = $y / ($size - 1);
            $tone  = (int) \round($base - 30 * $ratio);
            $color = \imagecolorallocate($image, $tone, $tone + 4, $tone + 12);
            \imagefilledrectangle($image, 0, $y, $size, $y, (int) $color);
        }

        \imagealphablending($image, true);

        // Silhouette: head and shoulders in a translucent institutional tone.
        $silhouette = \imagecolorallocatealpha($image, 47, 66, 112, 22);
        $headRadius = (int) \round($size * 0.15);

        \imagefilledellipse($image, (int) ($size / 2), (int) \round($size * 0.40), $headRadius * 2, $headRadius * 2, (int) $silhouette);
        \imagefilledellipse($image, (int) ($size / 2), (int) \round($size * 0.86), (int) \round($size * 0.62), (int) \round($size * 0.52), (int) $silhouette);

        \imagewebp($image, $absolute, 82);
        \imagedestroy($image);

        return $path;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function rgb(string $hex): array
    {
        $hex = \ltrim($hex, '#');

        return [
            (int) \hexdec(\substr($hex, 0, 2)),
            (int) \hexdec(\substr($hex, 2, 2)),
            (int) \hexdec(\substr($hex, 4, 2)),
        ];
    }
}
