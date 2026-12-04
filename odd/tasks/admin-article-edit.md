# Editar noticia (/admin/articles/{article}/edit)

Pantalla de edición del artboard `design/sat-ica-admin-article-edit/01-editor-enfocado.html`,
montada sobre el panel real (Blade + `resources/css/app.css`, sin Filament) y la misma
superficie `.satica-admin` que la bandeja de noticias.

## Specs

S1. Implementar `design/sat-ica-admin-article-edit/01-editor-enfocado.html` en el stack real:
"Use the artboard as the visual spec: map its parts to the project's existing components and styles,
and do not copy the artboard HTML verbatim." Colores, tipografía, espaciado, radios y sombras salen de
`design/system.md`; no se agregan tokens nuevos.

S2. La pantalla muestra, en este orden: miga "‹ Volver a Noticias"; encabezado "Editar noticia" con
badge de estado, "Última edición" (fecha + autor) y número de versión; barra de acciones con el
indicador "Cambios sin guardar" y los botones "Ver en el sitio ↗", "Guardar borrador" y
"Guardar cambios"; columna principal con la tarjeta "Contenido" (Título con contador sobre 200,
Slug deshabilitado, Resumen con contador sobre 500, Cuerpo con barra de formato y ayuda de párrafos);
columna lateral con las tarjetas "Publicación" (Estado, Fecha de publicación), "Organización"
(Categoría), "Permisos" y "Zona de riesgo" (acción de archivar).

S3. El slug queda fijo después de la primera publicación, con la explicación del artboard:
"El slug queda fijo después de publicar para no romper los enlaces que ya circulan."
En un artículo ya publicado o archivado el campo se muestra deshabilitado y el update ignora
cualquier slug enviado. La fecha de publicación es la evidencia de la que cuelga ese candado: una vez
almacenada no se borra nunca desde el formulario, y al guardar se conserva la hora original (el campo
del artboard solo lleva fecha).

S4. Autorización del área: solo `admin` y `editor` entran a la pantalla de edición y a su
update; cualquier otro rol y un invitado quedan afuera (403 / redirect al login) sin modificar la fila.
El alcance por autor que fijaba este spec queda reemplazado por S10, y la auditoría registra
quien guardó cada cambio.

S5. Errores de validación: alerta resumen con un enlace por campo inválido, campo marcado con
`aria-invalid` y mensaje asociado, y el contenido enviado por el usuario se conserva en el formulario.
Un guardado exitoso deja un mensaje de estado y vuelve al listado (o queda en la pantalla).

S6. Estados del artboard: la acción de archivar publica `status=archived` (no borra el registro,
el modelo usa soft deletes) y la tarjeta "Permisos" explica qué puede hacer el rol actual.

S7. El artboard incluye un bloque "Imagen destacada"; el modelo `Article` no tiene columna de imagen,
así que ese bloque no se implementa y la tarjeta "Organización" queda solo con Categoría.
**[Superado]** por `odd/tasks/hero-carousel-article-images.md` S5: `articles.image_path` existe y el
editor ofrece el control de imagen desde `ecddbe9`.

S8. La bandeja de noticias suma el enlace "Editar" en la columna de acciones de las filas editables,
como muestra `design/sat-ica-admin-articles/01-bandeja-tabla.html`.

S9. Cobertura: cada regla de S3–S5 y S8 tiene un test que la verifica por la interfaz pública
(código HTTP, HTML y estado en base), sin tocar almacenamiento interno. `./vendor/bin/pint --test`
y la suite completa quedan verdes.

S10. El área de prensa es una sola redacción: el rol `editor` (prensa) edita y publica cualquier
artículo, no solo los propios. Los módulos de banners y organigrama también quedan a su alcance, y la
matriz de roles del seeder lo refleja (`banners.view/create/edit/delete/track`, `orgchart.view/manage`).
La auditoría sigue registrando quién guardó cada cambio.

## Tasks

- T1 (S3, S4, S5, S9) — ruta `admin.articles.edit`/`admin.articles.update`, métodos `edit()`/`update()`
  en `ArticleController`, `UpdateArticleRequest` con validación y slug inmutable, autoría en el
  middleware/controlador, y sus tests. → sin commit (árbol con cambios ajenos sin commitear)
- T2 (S1, S2, S6, S7) — vista `admin/articles/edit.blade.php` + estilos `.satica-admin` del editar en
  `resources/css/app.css`, sin copiar el HTML del artboard. → sin commit
- T3 (S8, S9) — enlace "Editar" en la bandeja, suite completa y pint. → sin commit

## Log

L1 (2026-12-02) — pedido del usuario, verbatim:
"Implement the design artboard design/sat-ica-admin-article-edit/01-editor-enfocado.html
Artboard: design/sat-ica-admin-article-edit/01-editor-enfocado.html
Title: Editar A — Editor enfocado
Tradeoff: Documento al centro con acciones y metadatos a la vista en todo momento; el artículo largo empuja las acciones y el panel lateral no da lugar a una vista previa
Implement it in the project's real stack. Use the artboard as the visual spec: map its parts to the project's existing components and styles, and do not copy the artboard HTML verbatim.
Take colors, typography, spacing, radius and shadows from design/system.md, the project's token source."

L2 (2026-12-02) — decisiones de alcance:
- El artboard muestra "Imagen destacada"; `database/migrations/*_create_articles_table.php` no tiene
  columna de imagen y agregarla sería un cambio de esquema no pedido → S7 la omite.
- No existe `app/Policies`; hoy la autorización del módulo es el rol (`editor`, `admin`) por middleware.
  La matriz ya declara `articles.own.edit` / `articles.own.delete`, así que S4 implementa autoría.
- El árbol de trabajo tiene cambios ajenos sin commitear (`resources/views/layouts/public.blade.php`,
  `resources/views/welcome.blade.php`); este trabajo no commitea para no arrastrarlos.

L3 (2026-12-02) — el usuario confirmó el nombre institucional: "Servicio de Administración Tributaria
de Ica" y marca "SAT ICA". La pantalla nueva usa "SAT ICA" en la cabecera del módulo.

L4 (2026-12-02) — verificación independiente: FAIL por S3. Reproducido: con el artículo publicado, un
envío con `status=draft` + `published_at` vacío borraba la fecha, y en el guardado siguiente el slug ya
era editable (`PUT slug=enlace-nuevo` → URL pública rota). Corregido en `ArticleController::update()`:
la fecha almacenada no se borra y la hora se conserva. Tests
`testSlugStaysFrozenAfterUnpublishingWithAClearedDate` y `testSavingKeepsTheStoredPublicationTime`,
ambos observados RED antes del arreglo. S4 (autoría), S5 (errores), S6/S7/S8 y el alcance del CSS
pasaron sin hallazgos.

L5 (2026-12-02) — pedido del usuario, verbatim: "presa que vea toddo lo referente a articulo, banners y
organigrama". Decisión: `userCanEdit()` pasa a aceptar `admin` y `editor` (sin autoría), y el rol
`editor` del seeder suma banners y organigrama. Reemplaza la entrada `articles.own.edit` de la matriz;
los tests de autoría se invierten en consecuencia.

L6 (2026-12-02) — cierre de la sesión. Commits de la rama `feat/admin-panel-deploy-kit`:
- `e27e6df` feat(brand) — nombre institucional y marca SAT ICA.
- `8df3c85` fix(admin) — T3 (bandeja) y los estilos del panel, incluido el bloque del editar.
- `5e48119` feat(admin) — T1 y T2 (rutas, request, autoría, vista del editar, S10).
- `075a593` docs(design) — artboards del editor y de banners.
Suite al cierre: 158 tests / 807 assertions; pint verde. Decisiones pendientes para mañana: qué dirección de banners implementar y si prensa recibe `pages.*`.
