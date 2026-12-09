# Pendientes del panel editorial

Cierre de los cuatro pendientes que quedaron anotados al entregar el banner principal editable
(PR #12). Los tres primeros tocan el panel de prensa; el último es la evidencia en el documento de
esa tanda.

## Specs

S1. «Replicar el mensaje por causa real en `BannerRequest` y en los formularios de noticias/
organigrama»: toda subida que PHP no pudo completar dice su causa (sin directorio temporal, escritura
denegada, límite del servidor, llegada parcial) en lugar de culpar siempre al peso, y el peso
excedido informa el tamaño real y el máximo. Una sola regla compartida: no una copia por formulario.
El comportamiento de los formularios que ya funcionan no cambia.

S2. «Cargar `app.js` en los cuatro listados con chrome propio para que el drag & drop del organigrama
funcione ahí»: `admin/articles` (lista y editor), `admin/banners` y `admin/org-units` cargan el mismo
entrypoint que ya carga el shell del panel, sin romper el nonce del CSP.

S3. «Pantalla de categorías»: alta, edición y borrado en el panel con el permiso `categories.manage`,
sin entrada propia en la barra de módulos (se llega desde Noticias, igual que el hero desde Banners),
slug único generado desde el nombre y editable sólo mientras ninguna noticia lo use como enlace, y
borrado bloqueado —con mensaje— cuando la categoría tiene noticias asignadas.

S4. Registrar en `odd/tasks/hero-principal-editable.md` la columna `Commit` con los SHAs reales de la
tanda entregada en el PR #12.

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S1 | Regla compartida `App\Rules\UploadedImage` + los siete form requests que suben imágenes | `fdeda94` (regla y requests) + este commit (tests) |
| T2 | S2 | `app.js` en las cuatro vistas con chrome propio | `e513aa0` |
| T3 | S3 | `CategoryController`, `CategoryRequest`, rutas, vistas, enlace desde Noticias y tests | `2dac9ef` |
| T4 | S4 | `odd/tasks/hero-principal-editable.md` | este commit |

## Log

L1. «resolvamos los pendientes que quedaron»

L2. Pendientes anotados al cerrar el PR #12:

- Registrar los SHAs en la columna `Commit` de `odd/tasks/hero-principal-editable.md` (evidencia de la
  tanda); requiere su propio commit + PR.
- Replicar el mensaje por causa real en `BannerRequest` y en los formularios de noticias/organigrama.
- Cargar `app.js` en los cuatro listados con chrome propio para que el drag & drop del organigrama
  funcione ahí.
- Pantalla de categorías (el permiso `categories.manage` sigue sin uso).

L3. Decisión de alcance para S3: sin entrada propia en la barra de módulos. El menú del área de prensa
quedó con una sola fuente (`resources/views/admin/_nav.blade.php`) y tres módulos; las categorías son
una herramienta del módulo de Noticias y se alcanzan desde su bandeja, como el hero desde Banners.

L4. Evidencia de la entrega, en el orden en que se commiteó: T3 (`2dac9ef`, 13 tests nuevos), T2
(`e513aa0`, Sortable enlazado en `/admin/org-units` verificado en el navegador), T1 (`fdeda94`, la regla
en los siete formularios; 8 tests). El enlace a Categorías vive en la bandeja de Noticias, no en la
barra. Ajuste durante T1: los formularios donde la imagen es obligatoria ya no declaran `required`
sobre el archivo (una regla implícita reactiva el mensaje genérico de Laravel), así que la frase de
falta de imagen la da la propia regla con `requiredMessage` y el request repone el atributo en
`prepareForValidation()`.
