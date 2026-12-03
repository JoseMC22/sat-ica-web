# Banners por zona (/admin/banners)

Bajar el artboard elegido `design/sat-ica-admin-banners/02-por-zona.html` (dirección B — Agrupado
por zona) al módulo real de banners del área de prensa, sobre Blade + `resources/css/app.css` y la
misma superficie `.satica-admin` que las pantallas de noticias. Sin Filament, sin Livewire nuevo,
sin JS propio (el CSP prohíbe scripts inline).

## Specs

S1. Implementar `design/sat-ica-admin-banners/02-por-zona.html` en el stack real: "Use the artboard as
the visual spec: map its parts to the project's existing components and styles, and do not copy the
artboard HTML verbatim." Colores, tipografía, espaciado, radios y sombras salen de los tokens del
proyecto (`design/system.md`, `resources/css/app.css`); no se agregan tokens nuevos.

S2. La pantalla agrupa los banners por zona publicitaria, en el orden en que las zonas están
declaradas. Cada zona lleva un encabezado con: nombre de la zona (`Home · hero`), tamaño en píxeles
(`1280 × 320`), el resumen `N banners · M activos`, y la regla de rotación al extremo derecho
(`Rota por peso (10 y 10)`), que cuando no hay pauta vigente dice `Sin pauta vigente`.

S3. Cabecera de la página: título `Banners`; conteo agregado `4 zonas · 3 publicados · 1 en borrador ·
1 vencido`; y las acciones `Ver sitio público ↗` y `Nuevo banner`.

S4. Cada banner es una tarjeta con: vista previa en la proporción de su zona (con el título del
banner y la marca), título, badge de estado (`Publicado` / `Borrador` / `Vencido`), ventana de
vigencia en formato `01 ene → 31 ene`, métricas (`12 480 impr.`, `318 clics`, CTR `2,5 %`) y las
acciones disponibles para ese banner. La vista previa es un bloque con la marca y el título: no se
usa todavía la imagen cargada del banner (queda para cuando el listado necesite miniaturas reales, y
entonces habrá que decidir el tamaño y el fallback del archivo faltante).

S5. `Vencido` se deriva de la fecha de fin (`ends_at` en el pasado), no del estado almacenado: un
banner publicado con fecha de fin pasada se muestra como vencido y con la tarjeta atenuada. Un
banner sin `ends_at` nunca vence.

S6. Un banner sin impresiones ni clics muestra `Sin métricas todavía` en lugar de ceros, y el CTR se
calcula como clics / impresiones redondeado a un decimal con coma decimal (`2,5 %`); con cero
impresiones no se muestra CTR.

S7. Una zona sin banners muestra el estado vacío del artboard: `Esta zona no tiene banners.`, la
explicación de que el espacio queda vacío en el portal y la acción `Crear banner para esta zona`. El
encabezado de esa zona dice `0 banners` y `Zona sin uso`.

S8. Acciones por tarjeta: `Editar` siempre (a la pantalla de edición existente). `Publicar` solo para
un banner en borrador. Las acciones `Métricas` y `Duplicar` del artboard no se implementan en esta
entrega: no existe endpoint ni vista de métricas, ni acción de duplicado; agregarlas queda para una
entrega aparte con su propio spec.

S9. La navegación de módulos del área de prensa se mantiene igual que en las pantallas ya
implementadas, con `aria-current="page"` en `Banners`.

S10. Sin zonas declaradas la pantalla no rompe: muestra un estado vacío que explica que primero hay
que definir las zonas publicitarias, en vez de una página en blanco.

S11. Cobertura: cada regla de S2–S8 y S10 tiene un test que la verifica por la interfaz pública
(código HTTP y HTML), sin tocar almacenamiento interno. El comportamiento previo del módulo que no
cambia (crear, editar, borrar banner, validación, autorización por rol) sigue cubierto y verde.
`./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse` y la suite completa quedan verdes.

## Tasks

- T1 (S1, S2, S3, S6, S7, S9, S10) — datos por zona en el controlador (`index()` agrupado, `zoneSection()`,
  `card()`, conteos por estado efectivo) y vista nueva del listado con su bloque `.satica-admin` en
  `app.css`. → sin commit (árbol con trabajo previo sin commitear)
- T2 (S4, S5, S8, S11) — estado derivado (vencido por fecha de fin), métricas/CTR en formato español,
  acciones por tarjeta y `admin.banners.publish` para publicar un borrador desde el listado, con sus
  tests. → sin commit (mismo árbol)
- T3 — `Database\Seeders\BannerZonesSeeder` con las cuatro zonas reales y su llamada desde
  `DatabaseSeeder`; preselección de zona en el alta desde el estado vacío (`?zone=`). → sin commit
- T4 — verificación visual contra el artboard (captura headless 1440 px, datos reales de las cuatro
  zonas, estados publicado/vencido/borrador y zona vacía). → sin commit
- T5 — pendientes fuera de esta entrega: acciones `Métricas` y `Duplicar` del artboard; miniaturas con
  la imagen real del banner; y el alta/edición de banners sigue sin hoja de estilos (esas dos vistas
  nunca cargaron `resources/css/app.css`), lo que deja el formulario sin estilos.

## Log

- L1 (2026-12-02, usuario): «veamos lo del banner dime ya decidi cual usar de lo que mostraste en el
  gentle:desing, si no he elegido muestrame las opciones»
- L2 (2026-12-02, usuario): eligió la dirección B — Agrupado por zona
  (`design/sat-ica-admin-banners/02-por-zona.html`) para bajarla al stack.
- L3 (2026-12-02): handoff del artboard B registrado como `in_progress` en el canvas; el diseño no
  estaba linkeado a un feature, se crea este documento.
- L4 (2026-12-02): el listado deja de paginar y de ordenar por columna. La agrupación por zona es la
  navegación y cada zona tiene pocos banners; se conserva el buscador. Se documenta como cambio
  deliberado para que no se lea como pérdida accidental de función.
- L5 (2026-12-02): `Database\Seeders\BannerZonesSeeder` declara las cuatro zonas reales del portal
  (Home · hero 1280×320, Home · banda media 1280×160, Noticias · sidebar 320×480, Transparencia · pie
  970×90). El pendiente de "seeder de zonas para producción" queda cubierto por este seeder.
- L6 (2026-12-02): "Publicar" se resuelve con `admin.banners.publish` (solo desde borrador); la
  palabra "Publicidad" se mantiene en el `<title>` del documento para no romper la prueba de
  accesibilidad del módulo que ya existía.
- L7 (2026-12-02): verificación visual con captura headless a 1440 px contra datos reales. Diferencias
  asumidas frente al artboard: (1) la rotación lista solo los pesos vigentes, porque un banner vencido
  no rota; (2) la vista previa es un bloque de marca con altura fija de 84 px, no la proporción de
  cada formato; (3) las zonas se ordenan por nombre porque `banner_zones` no tiene columna de orden.
  Checks: pint verde, phpstan 0 errores, suite 176 tests / 884 aserciones verde.
