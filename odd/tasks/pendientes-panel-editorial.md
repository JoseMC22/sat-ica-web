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

S5. (agregada por la verificación de S3) El slug de una categoría se puede editar sólo mientras ninguna
noticia la use como enlace: cuando tiene noticias, el campo se muestra deshabilitado —como hace
`ArticleController::slugIsLocked()` con las noticias publicadas— y el servidor rechaza el cambio con un
mensaje en español en vez de aceptarlo en silencio. Las pruebas durables que dejó el verificador se
adoptan: matriz de permisos de las cinco rutas, el rechazo del cambio de slug, el entrypoint con CSP
sin script inline en las cuatro pantallas del panel y la obligatoriedad de la imagen por JSON.

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S1 | Regla compartida `App\Rules\UploadedImage` + los siete form requests que suben imágenes | `fdeda94` (regla y requests) + este commit (tests) |
| T2 | S2 | `app.js` en las cuatro vistas con chrome propio | `e513aa0` |
| T3 | S3 | `CategoryController`, `CategoryRequest`, rutas, vistas, enlace desde Noticias y tests | `2dac9ef` |
| T4 | S4 | `odd/tasks/hero-principal-editable.md` | este commit |
| T5 | S5 | Bloqueo del slug en `CategoryRequest`/`CategoryController`/vistas + las cuatro pruebas del verificador | este commit |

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

L5. Verificación independiente (S1-S4): S1 cumple (regla única en los siete requests; lobstras de causa,
peso y obligatoriedad probadas con peticiones reales; `.txt` renombrado sigue rechazado por MIME), S2
cumple con evidencia de CSP y de que no hay script ejecutable sin nonce (el arrastre real queda sin
verificar por falta de navegador en el verificador), S4 cumple con salvedades de mapeo de filas, y S3
**no cumple** una cláusula: el slug de una categoría con noticias se podía cambiar en silencio. Se abre
S5 y T5 para cerrarlo, con las cuatro pruebas que el verificador dejó escritas.
(`e513aa0`, Sortable enlazado en `/admin/org-units` verificado en el navegador), T1 (`fdeda94`, la regla
en los siete formularios; 8 tests). El enlace a Categorías vive en la bandeja de Noticias, no en la
barra. Ajuste durante T1: los formularios donde la imagen es obligatoria ya no declaran `required`
sobre el archivo (una regla implícita reactiva el mensaje genérico de Laravel), así que la frase de
falta de imagen la da la propia regla con `requiredMessage` y el request repone el atributo en
`prepareForValidation()`.
