# Organigrama del área de prensa (/admin/org-units)

Bajar el artboard elegido `design/sat-ica-admin-orgchart/01-arbol-y-ficha.html` (dirección A — Árbol y
ficha) al módulo real del organigrama, sobre Blade + `resources/css/app.css` y la superficie
`.satica-admin` que ya usan noticias y banners. Sin Filament, sin JS nuevo: el reordenamiento por
arrastre ya existe (`resources/js/app.js`, SortableJS) y las flechas ↑↓ usan los endpoints actuales.

## Specs

S1. Implementar `design/sat-ica-admin-orgchart/01-arbol-y-ficha.html` en el stack real: "Use the
artboard as the visual spec: map its parts to the project's existing components and styles, and do not
copy the artboard HTML verbatim." Colores, tipografía, espaciado, radios y sombras salen de los tokens
del proyecto; no se agregan tokens nuevos.

S2. Cabecera de página: título `Organigrama`; conteo `9 unidades · 7 publicadas · 2 en borrador · 1
publicada oculta` con los números reales; y las acciones `Ver organigrama público ↗` (ruta pública del
organigrama, abre en pestaña nueva) y `Nueva unidad` (alta existente).

S3. Árbol: cada unidad es una fila con avatar de iniciales, nombre, `Cargo · Responsable` debajo, badge
de estado (`Publicada` / `Borrador`), las flechas `↑` `↓` de su nivel y el enlace `Editar`. La primera
y la última unidad de un nivel tienen la flecha correspondiente deshabilitada. La jerarquía se ve por
indentación con riel a la izquierda.

S4. El árbol conserva el contrato del reordenamiento por arrastre que ya funciona: cada `<ul>` lleva
`data-sortable-org`, `data-org-reorder-url`, `data-org-parent-id` y `data-org-level`; cada `<li>` lleva
`data-org-id`; dentro de cada `<li>`, el contenedor de la fila lleva `data-org-position` con su número
de orden y el asa de arrastre que espera `resources/js/app.js`. La prueba de alcance existente depende
de esos atributos.

S5. Selección: la unidad elegida queda resaltada en el árbol (no solo por color: también con
`aria-current`) y alimenta la ficha lateral. La selección viaja en la URL (`?unidad={id}`) para poder
recargar o compartir la pantalla; un id inexistente o ausente cae en la primera unidad raíz disponible.

S6. Ficha lateral (sticky en escritorio): nombre, badge de estado, `Cargo`, `Responsable`, `Correo`,
`Teléfono`, `Posición` (`3 de 4 en su nivel`), `Dependencias` (`4 unidades directas`, indicando cuántas
están publicadas), la ruta/ancla del portal cuando la unidad se publica, el bloque `Mover a` (select de
padres válidos + posición + botón `Mover`), las acciones `Editar ficha`, `Agregar dependencia` y `Ver en
el portal ↗`, y una zona de riesgo con `Eliminar` que explica que las dependencias suben un nivel.

S7. Aviso de rama oculta: si la unidad está publicada pero algún ancestro no lo está, la ficha avisa
que no se ve en el portal, nombra el ancestro en borrador más cercano y ofrece ir a editarlo; en el
árbol esa fila se marca `Publicada oculta`. La regla es la misma que aplica el sitio público: una unidad
solo se publica si toda su rama está publicada.

S8. Conteos: unidades totales, publicadas, en borrador y publicadas ocultas, calculados de los datos
(una publicada oculta es una unidad publicada con al menos un ancestro sin publicar).

S9. Mover: las flechas `↑` `↓` mueven dentro del mismo nivel llamando al endpoint existente
`admin.org-units.move` con el `parent_id` de su nivel y `position` = índice actual ∓ 1, y vuelven al
listado con un mensaje de estado. El bloque `Mover a` cambia de dependencia y posición. Un movimiento
inválido (la unidad a sí misma o a una de sus descendientes) no cambia nada y muestra el error; el
select de padres no ofrece esas opciones.

S10. Filtros por querystring, validados en el servidor: `search` (nombre, cargo, responsable o correo)
y `estado` (`todas`, `publicadas`, `borrador`, `ocultas`). Con un filtro activo el árbol muestra solo
las ramas que matchean, conservando a los ancestros necesarios para entender la jerarquía.

S11. Estados vacíos: sin unidades, un estado vacío explica que hay que crear la raíz y ofrece la acción;
si un filtro no devuelve nada, muestra el término activo y cómo limpiarlo. Ningún estado inventa datos.

S12. Responsive: por debajo de 1100 px el árbol y la ficha se apilan; a 820 px la barra de módulos se
oculta como en el resto del admin, las flechas siguen accesibles por teclado y no aparece scroll
horizontal de página. Foco visible en todos los controles y objetivos táctiles de al menos 28 px.

S13. Cobertura: cada regla de S2–S12 tiene un test que la verifica por la interfaz pública (código HTTP
y HTML), sin tocar almacenamiento interno. Los cuatro tests existentes de `tests/Feature/OrgUnitTest.php`
(alta con foto, portal que oculta ramas en borrador, reorder/move y alcance por rol) siguen verdes sin
modificarse. `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse` y la suite completa quedan verdes.

## Tasks

- T1 (S1–S13) — pantalla del organigrama: `index()` con selección, conteos, filtros y datos de la ficha;
  vista nueva del listado; bloque `.satica-admin` del árbol y la ficha en `app.css`; tests nuevos.
  → sin commit

## Log

- L1 (2026-12-02, usuario): «vayamos por la pantalla del organigrama usa gentle:desing»
- L2 (2026-12-02, usuario): eligió la dirección A — Árbol y ficha
  (`design/sat-ica-admin-orgchart/01-arbol-y-ficha.html`).
- L3 (2026-12-02): tres direcciones diseñadas en `design/sat-ica-admin-orgchart/` (A árbol y ficha, B
  árbol operativo, C vista de publicación); las otras dos quedan como alternativas.
- L4 (2026-12-02): contenido de los artboards = las cinco unidades del artboard público más cinco
  unidades ilustrativas que muestran profundidad de tres niveles y los estados borrador/oculta. El
  organigrama no tiene seeder; crearlo queda fuera de esta entrega.
- L5 (2026-12-02): T1 implementada. `index()` deriva conteos, árbol filtrado, selección por `?unidad=` y
  los datos de la ficha desde `OrgChartService::adminTree()`; la vista reproduce el contrato de
  SortableJS (`data-org-drag-handle` incluido) para no romper el arrastre que ya existía.
- L6 (2026-12-02): cambios deliberados frente al código previo, para revisión: (1) con `search` o
  `estado` activo la fila no ofrece asa de arrastre, porque el reorder exige la lista completa de
  hermanos y la vista filtrada es un subconjunto; las flechas ↑↓ siguen activas; (2) `move()` con
  petición no-JSON ahora vuelve al listado con `session('error')` en lugar de responder un 422 JSON al
  navegador (las peticiones JSON conservan el 422); (3) los formularios "Mover" y "Eliminar" por fila
  se retiraron: viven solo en la ficha (las flechas quedan por fila).
- L7 (2026-12-02): verificación con captura headless a 1440 px sobre datos reales de las diez unidades.
  Checks: pint verde, phpstan 0 errores, suite 187 tests / 1035 aserciones verde (baseline 176/884).
  Posición en el bloque "Mover a" es 0-based como el endpoint; la etiqueta lo dice explícitamente.
