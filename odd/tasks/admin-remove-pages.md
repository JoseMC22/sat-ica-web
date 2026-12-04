# Retirar el módulo institucional del panel y estilizar los formularios del área

Sacar del panel de administración el apartado «Páginas» (páginas institucionales, normativa y
transparencia), dejando el área de prensa con Noticias, Banners y Organigrama, y arreglar la deuda
visual de los formularios de alta/edición de banners y de organigrama, que nunca cargaron la hoja del
panel. El contenido público de Quiénes Somos, Normativa y Transparencia se conserva tal cual.

## Specs

S1. «borrar el apartado de pagina, solo quedarnos con noticias, banners y cronograma en la parte de
articles». La barra de módulos del área de prensa queda con exactamente tres entradas —`Noticias`,
`Banners`, `Organigrama`— en todas las pantallas que la dibujan (`/admin/articles`, el editor de
noticias, `/admin/banners`, `/admin/org-units` y los formularios de alta/edición de esas dos
secciones). Ninguna pantalla del área enlaza ya a `/admin/about-pages`.

S2. El módulo institucional del panel se retira completo: dejan de existir las rutas
`admin.about-pages.*`, `admin.legal-documents.*` y `admin.transparency-items.*`, y con ellas sus
controllers (`app/Http/Controllers/About`), sus FormRequests (`AboutContentRequest`,
`AboutPageRequest`, `LegalDocumentRequest`, `TransparencyItemRequest`) y sus vistas
(`resources/views/admin/about`). `GET /admin/about-pages`, `/admin/legal-documents` y
`/admin/transparency-items` responden 404. No se borran modelos, tablas, migraciones ni el contenido
guardado.

S3. El sitio público conserva las páginas institucionales con su contenido guardado: `/quienes-somos`,
`/normativa` y `/transparencia` responden 200 y muestran los `AboutPage`, `LegalDocument` y
`TransparencyItem` existentes. Esas vistas públicas y sus closures de `routes/web.php` no se tocan.

S4. La matriz de permisos pierde lo que existía solo para ese módulo: `pages.view` y `pages.edit`
desaparecen del seeder y con ellas el rol `transparencia`, cuyo único propósito era acceder a ese
módulo. El resto de la matriz no cambia: `editor` conserva noticias, categorías/etiquetas, banners y
organigrama; `author` y `publicidad` quedan igual.

S5. Los formularios de alta y edición de banners y de unidades del organigrama cargan
`resources/css/app.css` igual que sus pantallas de lista, de modo que la superficie `.satica-admin`
(topbar, botones, tarjetas y campos) se aplique también ahí y no queden controles sin estilo.

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S1, S2, S3 | Tests primero: barra de módulos con tres entradas, rutas del módulo en 404 y páginas públicas intactas | `607affc` (con T2) |
| T2 | S1, S2 | Retirar rutas, controllers, FormRequests y vistas; limpiar las cuatro barras de módulos | `607affc` |
| T3 | S4 | Seeder, `RoleMatrixTest` y `SECURITY.md` sin `pages.*` ni rol `transparencia` | `93b148e` |
| T4 | S5 | `create`/`edit` de banners y de organigrama con la hoja del panel | `240baf2` + `2665543` |

## Log

L1 (usuario, verbatim): «ok empezemos con el punto 1, pero antes quiero borrar el apartado de pagina,
solo quedarnos con noticias, banners y cronograma en la parte de articles.»

L2 (decisión del usuario, elección entre tres alcances): «Borrar el módulo institucional completo» —
pestaña, rutas, controllers, vistas y tests; el contenido público sigue mostrándose pero deja de ser
editable desde el panel.

L3 (evidencia de exploración): las páginas públicas `/quienes-somos`, `/normativa` y `/transparencia`
son closures de `routes/web.php` (líneas 116-175) que consultan los modelos directamente; no usan los
controllers de `app/Http/Controllers/About`. Borrar el módulo del panel no afecta al sitio público.

L4 (evidencia de exploración): la barra de módulos está duplicada como array `$modules` en cuatro
vistas (`admin/articles/index`, `admin/articles/edit`, `admin/banners/index`, `admin/org-units/index`),
cada una con su `$current`. El rol `transparencia` del seeder tiene como permisos exactos
`pages.view`, `pages.edit`, `orgchart.view`; sin el módulo queda sin propósito.

L5 (RED observado): `AdminInstitutionalModuleRemovedTest` falló en 3 de 4 casos antes del cambio
(la barra seguía mostrando «Páginas», `Route::has('admin.about-pages.index')` era `true` y
`pages.*` seguía sembrado); el cuarto caso, las páginas públicas, ya pasaba y debe seguir pasando.
`AdminFormShellTest` falló antes de T4 con «no panel surface on /admin/banners/create».

L6 (evidencia de resultado): suite completa 187 tests / 1010 aserciones en verde, `pint --test`
limpio, `phpstan` 0 errores, `npm run build` verde.

L7 (tamaño del slice): el primer commit son 1892 líneas cambiadas y el conjunto llega a 2302, muy
por encima del slice de ~400. Se acepta porque casi todo es borrado de las doce vistas y los tres
controllers retirados, no lógica nueva: el diff se revisa por archivos eliminados. La entrega va
como un único PR, porque partir el borrado dejaría commits con rutas que ya no existen y tests que
no compilan.

L8 (evidencia visual): captura headless a 1440 px de `/admin/banners/create` y
`/admin/org-units/create` contra el CSS compilado. La primera captura mostró la tarjeta del
formulario a 400 px: la regla del sign-in `.form-card { width:100%; max-width:400px }` estaba sin
scope y es la misma fuga que el `.btn-primary { width:100% }` anterior. Corregido en `2665543`
(regla acotada a `.satica-signin-body`, guardada por `CssScopingTest`) y la tarjeta del panel se
limita a 760 px para que un formulario de una columna no se estire a 1200 px.

L9 (verificación independiente, `gentle-ai-verify`): **PASS en S1-S5**. S1 cincuenta anclas medidas en las
8 pantallas del área, cero `href` al módulo retirado; S2 las 18 rutas ausentes y las 6 URLs en 404
para admin, editor e invitado, con modelos, migraciones y filas intactos; S3 las tres páginas
públicas renderizan contenido guardado y ocultan borradores; S4 matriz exacta desde la base
(editor 15, author 4, publicidad 5, admin 24, super-admin 27); S5 las cuatro pantallas con
`body.satica-admin`, la hoja compilada, la barra de tres módulos, cero `style=` y cero `<script>`
inline, y los 19 campos con `id`, `label[for]` y `aria-describedby`. Dejó tres restos literales,
corregidos en `3ee9d60`: dataset `user_roles` de `pest.php`, docblock de la migración de
`about_pages` y el conteo de roles del README.

L10 (decisiones sobre los avisos del verificador):

- No se commitea el test-sonda que ofreció: sus 9 métodos duplican `AdminInstitutionalModuleRemovedTest`
  y `AdminFormShellTest`, que ya corrió en verde sobre el árbol. Sí se toma su ángulo más fuerte: el
  404 se verifica ahora para admin, editor e invitado.
- No se agrega migración de limpieza: los permisos `pages.*` y el rol `transparencia` que quedan en una
  base ya sembrada no habilitan nada (ninguna ruta los lee) y borrarlos sería tocar datos guardados sin
  pedido explícito. En el despliegue hay que reasignar a esas cuentas a `editor` o `admin`, porque
  `User::canAccessPanel()` ya no lista el rol.
- `$modules` sigue duplicado en las cuatro vistas de lista/editor mientras los formularios usan
  `x-admin-shell`. El componente es el destino; migrar las cuatro vistas queda pendiente para no
  ampliar este cambio ni re-verificar visualmente cuatro pantallas ya validadas.
- El bloque de errores de `x-accessible-field` es inerte en estas pantallas porque los endpoints
  responden 422 JSON: es previo a esta feature y no se tocó.

L11 (evidencia final): suite completa 188 tests / 1019 aserciones en verde, `pint --test` limpio,
`phpstan` 0 errores, `npm run build` verde y capturas headless a 1440 px de las dos pantallas de
alta. Seis commits en `feat/admin-remove-pages`; sin push ni PR (decisión del usuario).
