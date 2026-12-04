# Banners en el sitio público y contenido demostrativo real

El área de prensa ya tiene noticias, banners y organigrama, pero el sitio público no renderiza banners en
ninguna parte: el partial `partials/zone-banner.blade.php` existe y no lo incluye ninguna vista. Para poder
revisar el portal con contenido real se conectan las cuatro zonas publicitarias y se siembra contenido
demostrativo con imágenes generadas (banners y fotos del organigrama).

## Specs

S1. «los ejemplos que hay en articles, banner y en org-units, que sean reales agrega o genera imagenes
referenciales para que esos ejemplos se vea reflejado en la pagina publica. y asi pueda yo ver revisar
mejor.»

S2. Las cuatro zonas publicitarias se renderizan en el sitio público: `home-hero` (1280×320) y `home-band`
(1280×160) en la home, `news-sidebar` (320×480) en la columna lateral de `/noticias` y
`transparency-foot` (970×90) al pie de `/transparencia`. Se resuelven con
`BannerRotationService::selectForZone()` y se pintan con `partials.zone-banner`, que sólo muestra banners
vigentes y publicados. Una zona sin banner vigente no deja hueco, borde ni texto.

S3. `DemoContentSeeder` deja contenido demostrativo idempotente: seis noticias publicadas con categoría y
fechas repartidas en las últimas semanas, un banner vigente por zona con imagen generada en
`storage/app/public/demo/` y métricas de ejemplo, y cinco unidades del organigrama publicadas con foto,
cargo, responsable y jerarquía. Volver a correrlo no duplica ni pisa contenido existente.

S4. Las imágenes se generan con GD dentro del seeder (gradiente de marca + logotipo institucional para los
banners; retrato genérico para las unidades), sin dependencias nuevas y sin archivos binarios versionados.

S5. El contenido de demo no entra en `DatabaseSeeder`: producción no recibe noticias, banners ni
organigrama inventados. Se ejecuta a mano con `php artisan db:seed --class=DemoContentSeeder`.

## Tasks

| ID | Specs | Ruta |
| --- | --- | --- |
| T1 | S2 | Resolver el banner de cada zona en las closures de `routes/web.php` y pintarlo en home, noticias y transparencia |
| T2 | S3, S4, S5 | `DemoContentSeeder` con imágenes GD, noticias, banners y organigrama |
| T3 | S2, S3 | Tests de render público (con y sin banner vigente) y verificación visual contra el servidor local |

## Log

L1 (usuario, verbatim): «los ejemplos que hay en articles, banner y en org-units, que sean reales agrega o
genera imagenes referenciales para que esos ejemplos se vea reflejado en la pagina publica. y asi pueda yo
ver revisar mejor.»

L2 (hallazgo de exploración): ninguna vista pública incluye `partials/zone-banner`; el módulo de publicidad
existía sólo del lado del panel. `BannerRotationService::selectForZone()` ya resuelve rotación por peso y la
cláusula `active()`, y el partial ya resuelve imagen, destino y tracking anónimo.

L3 (alcance): para que los banners «se vean reflejados» hay que conectar las cuatro zonas; el contenido
demostrativo cubre noticias, banners y organigrama, que son los tres módulos que el usuario nombró.

L4 (evidencia de resultado): los banners se renderizan en las cuatro zonas (capturas a 1440 px de
`/`, `/noticias`, `/organigrama` y `/transparencia` contra el servidor local) y el seeder deja 4
banners, 5 unidades y 6 noticias. `PublicBannerSlotsTest` fija el contrato: 4 casos, RED observado
sin el render y verde después.

L5 (hallazgo de entorno): el sitio usa `APP_URL=http://localhost:8000` y el CSP declara
`img-src 'self' data: https:`. Abierto por `127.0.0.1:8000`, el navegador bloquea las imágenes
porque el origen no coincide y los banners se ven rotos. Los datos de demo viejos (4 banners con
archivos inexistentes y el árbol «Superintendencia» de la demo anterior) se limpiaron: los banners
sin archivo se borraron y el árbol viejo se dejó sin publicar para que el organigrama público muestre
solo la estructura nueva.

L6 (deuda declarada): `Article` no tiene columna de imagen, así que las tarjetas de noticia siguen
mostrando la figura decorativa del artboard (`partials/news-card`). Agregar «imagen destacada» es una
feature aparte: columna, migración, campo en el editor y vista.
