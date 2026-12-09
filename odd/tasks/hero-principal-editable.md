# Banner principal (hero) editable desde el panel

Hasta ahora el hero de la portada tenía dos mitades muy distintas: el carrusel de avisos ya se editaba
en `admin/banners`, pero la imagen del frontis, el título, la bajada y los dos botones seguían escritos
a mano en `resources/views/welcome.blade.php`. Esta entrega mueve ese contenido a una fila editable y
le da su propia pantalla en el panel.

Supersede la spec S2 de `odd/tasks/hero-carousel-article-images.md` («el banner principal será siempre
el mismo que está ahora»): el primer slide sigue siendo el principal, pero ahora su foto se cambia.

## Specs

S1. «quiero que tmb se pueda editar el banner principal»: el hero de la portada conserva su estructura
y sus clases, pero la imagen de fondo del primer slide, el título `<h1>`, la bajada y los dos botones
(texto y destino) se leen de la base y se editan desde el panel, no desde el Blade.

S2. Pantalla nueva «Banner principal» en `/admin/banner-principal` (roles `editor` y `admin`, misma
barra de módulos que el resto del área de prensa) con vista previa de la imagen vigente; al guardar
confirma con un mensaje y no pierde la imagen anterior si sólo se cambian textos.

S3. Sin imagen subida la portada sigue mostrando `frontis.jpeg`, así que una instalación recién
sembrada no queda con el hero vacío; el seeder crea la fila con los textos que la portada muestra hoy y
no pisa lo que un editor ya escribió.

S4. Los destinos de los botones aceptan sólo `http://`, `https://`, una ruta interna (`/...`) o un ancla
(`#...`). Cualquier otro esquema (`javascript:`, `data:`, …) se rechaza con un mensaje en español y no
se guarda nada.

S5. El carrusel no cambia: los banners activos de la zona `home-hero` siguen rotando detrás del primer
slide, y el bloque de texto se sigue ocultando cuando el slide mostrado es un banner.

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S3 | Migración `hero_sections`, modelo `HeroSection`, seeder y SQL de despliegue | `c58016b` |
| T2 | S2, S4 | `HeroSectionRequest`, `Admin\HeroSectionController`, rutas, vistas y entrada en la barra | `c58016b` (request y rutas) + `8b6597b` (vistas) + `0bc0f00` (barra) |
| T3 | S1 | `welcome.blade.php` y la ruta `/` consumen la fila editable | `c58016b` (datos de la ruta) + `8b6597b` (portada) |
| T4 | S5 | Tests de la pantalla y la portada; suite, Pint y PHPStan | `8b6597b` (`AdminHeroSectionTest`) + `0bc0f00` (`AdminNavModulesTest`) |

Entregado en el PR #12 (merge `889cee3`). La entrada de la barra de módulos de S2 terminó siendo
parte del refactor de la barra única (`0bc0f00`): la pantalla del hero marca el módulo Banners y no
tiene entrada propia, porque el hero es el primer slide del mismo carrusel que la zona `home-hero`.
Los commits de la tabla son los que están en `main`.

## Log

L1 (usuario, verbatim): «ok nos olvidamos tmb hacer que ekl banner principal se pueda editar, porque
creo que solo se esta editando solo 2 imagenes del carrusel. quiero que tmb se pueda editar el banner
principal.»

L2 (alcance elegido por el usuario): «Imagen + textos del hero» — imagen de fondo, título, bajada y los
dos botones (texto + destino) desde una pantalla propia. El panel de «Accesos institucionales», el
eyebrow y el intervalo del carrusel quedan fuera de alcance.

L3 (estado previo, evidencia): el carrusel rota hasta 4 banners de `home-hero` (`routes/web.php:39`),
todos editables en `admin/banners`; el primer slide (`frontis.jpeg`), el `<h1>`, la bajada y los botones
estaban hardcodeados en `resources/views/welcome.blade.php:41-69`. No existía tabla de settings ni
pantalla para ese contenido.

L4 (evidencia de resultado): suite completa **215 tests / 1181 aserciones** en verde, `pint --test`
limpio, `phpstan` 0 errores, `npm run build` verde. Tests nuevos en `tests/Feature/AdminHeroSectionTest.php`
(7): pantalla con la copia vigente, guardado que cambia la portada, frontis como fallback sin imagen,
subida de fondo con vista previa y render en el home, rechazo de `javascript:` sin guardar nada, 403
para `publicidad` y 200 para `editor`/`admin`, y el seeder que no duplica ni pisa la fila.

L5 (nota de verificación): la base MySQL local (`127.0.0.1:3307`) no estaba levantada, así que la
migración se validó a través de la suite (sqlite en memoria recrea el esquema en cada test) y el DDL
espejo se actualizó en `database/mysql/01_schema.sql` + `05_seed.sql` para el despliegue por phpMyAdmin.
Pendiente de observar en el navegador contra la base local cuando el contenedor esté arriba.
