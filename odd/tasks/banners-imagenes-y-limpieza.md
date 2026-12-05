# Banners solo imagen, medidas de subida y limpieza de restos

Quinta vuelta del área de prensa: los banners quedan como imagen pura (sin botón propio), los
formularios de subida declaran medidas y formato, se reasignan las cuentas del rol eliminado
`transparencia` y se borra el código que quedó sin uso. Cierra con un informe sobre Archify.

## Specs

S1. «los banner son solo imagenes no llevaran boton, queda el ver mas...»: el banner no tiene texto
de enlace propio. Se elimina el campo `cta_label` del formulario y de la base, y el carrusel
mantiene el enlace fijo «Ver más…» sobre la creatividad cuando hay `link_url`.

S2. «dejame el ancho y alto de las fotos de avatar, noticias, y banners para que se vean bien no
quiero que se pixelen a la hora de subir y el formato recomendado»: cada formulario de subida declara
ancho × alto recomendado y mínimo, formato y límite de peso; los valores declarados coinciden con el
tamaño real con el que el sitio público renderiza cada imagen.

S3. «reasignalos a editor y admin»: ninguna cuenta queda con el rol `transparencia`; las que lo
tenían pasan a `editor` (o `admin`).

S4. «elimina los resto de codigo que no se usen actualmente»: se borra sólo código sin uso
verificable. No se toca lo que las páginas públicas institucionales siguen leyendo (modelos
`AboutPage`, `LegalDocument`, `TransparencyItem` alimentan `/quienes-somos`, `/normativa` y
`/transparencia`).

S5. «a que te refieres con impresiones ?»: se explica la diferencia impresión/clic y se deja anotado
si conviene medirlas. Contar impresiones no entra en esta tanda sin pedido explícito.

S6. «me informaron sobre archify ... investiga eso ya que quiero mostrar a otras personas como
funciona mi flujo de trabajo»: informe con qué es, qué produce, qué cuesta y una recomendación
concreta para la presentación. Sin instalar nada en el proyecto.

S7. «SecureFileUpload::delete() es viable usarlo ? si noes asi eliminalo recuerdo que el borrado debe
ser un softdelete»: el borrado de banners y noticias es lógico, así que el archivo subido **no** se
elimina nunca. El método de borrado de archivos se retira.

S8. «badge «Módulo de noticias en preparación» elimina el badge»: el estado vacío del home deja de
anunciar un módulo que ya está en producción.

S9. «instal el archify para generar le material de la presentancion quiero probarlo siempre y cuando
si no me convence exista la opcion de eliminarlo»: se instala la skill fuera del repositorio, con una
vía de desinstalación en un comando, y se comprueba que renderiza.

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S1 | Quitar `cta_label` del banner (formulario, request, modelo, migración `dropColumn`, tests) | `feat(banners): los banners quedan sólo como imagen` |
| T2 | S2 | Medidas y formato en los formularios de banner, noticia y avatar + validación de dimensiones | `feat(admin): medidas y formato recomendados en las subidas` |
| T3 | S3 | Reasignar cuentas del rol `transparencia` a `editor`/`admin` y limpiar filas huérfanas | `chore(rbac): reasignar el rol transparencia` |
| T4 | S4 | Eliminar código muerto verificado | `chore(repo): quitar código sin uso` |
| T5 | S5-S6 | Informe de impresiones y de Archify (sin código) | — |
| T6 | S7-S8 | Retirar `SecureFileUpload::delete()` y el badge «Módulo de noticias en preparación» | `chore(admin): borrar solo es logico y el modulo ya esta` |
| T7 | S9 | Instalar la skill Archify fuera del repo y probar un render | — |

## Log

L1 (usuario, verbatim): «1- los banner son solo imagenes no llevaran boton, queda el ver mas...
2- a que te refieres con impresiones ?
3- esas fotos los ire agregando yo buscara unas de ejemplo dejame el ancho y alto de las fotos de
avatar, noticias, y banners para que  se vean bien no quiero que se pixelen a la hora de subir y el
formato recomendado.
4- reasignalos a editor y admin
5- elimina los resto de codigo que no se usen actualmente.
otra cosa me informaron sobre archify para diagramar el flujo de mi sistema podrias crees que debemos
usarlo ? investiga eso ya que quiero mostrar a otras personas como funciona mi flujo de trabajo
cuando lo presente terminado.»

L2 (respuesta a S5): una **impresión** es cada vez que el carrusel muestra un banner a un visitante;
un **clic** es cuando alguien sigue su enlace. Hoy sólo se cuenta el clic, así que el panel no puede
mostrar CTR (clics ÷ vistas). Medir impresiones necesita un contador por render del slide sin sesión ni
identificador de visitante; no entra en esta tanda.

L3 (S3, estado local): la base de desarrollo (`database/database.sqlite`) no tenía ninguna cuenta con
el rol `transparencia`, así que el reasignado fue un no-op verificado. Se borraron las filas huérfanas
que quedaban: el rol `transparencia` y los permisos `pages.view`/`pages.edit`. La base quedó con
`admin, author, editor, publicidad, super-admin` y `editor` con 15 permisos. Para una base ya
existente en producción el reasignado es un paso previo al despliegue y quedó documentado con SQL en
`README.md` (borrar el rol con cuentas dentro las dejaría sin acceso al panel).

L4 (S1, decidido): el banner queda como imagen pura. Se borró `cta_label` del formulario, de
`BannerRequest`, del modelo (con la columna, vía migración `2026_12_06_000000`) y `linkLabel()`
devuelve el texto fijo «Ver más…». El carrusel sigue mostrando el enlace sólo cuando el banner tiene
`link_url` e `is_clickable`.

L5 (S2, decidido): las medidas van como texto de ayuda en el formulario y como tabla en el README, no
como validación dura. Rechazar una foto real de 300 × 300 px por tamaño obliga a reeditarla sin
ganar nitidez; el sistema ya declara su propio límite (2500 px de lado, 5 MB) y convierte a WebP.
Los números declarados salen del render real: hero 1280 × 320 (4:1), tarjeta/nota 16:9, retrato en
círculo 1:1.

L6 (S4, auditoría): se borró sólo lo verificado sin referencias — `partials/zone-banner.blade.php`,
`components/section-heading.blade.php`, las reglas CSS `.logo-img`, `.grid3`, `.pill-card`,
`.satica-admin .b-exp` (y su entrada en el colapso de 900 px) y las relaciones `BannerZone::banners()`
y `OrgUnit::parent()`. Se conservó a propósito:
- `AboutPage`, `LegalDocument`, `TransparencyItem` con factories y seeder: siguen alimentando
  `/quienes-somos`, `/normativa` y `/transparencia` desde `routes/web.php`.
- `BannerRotationService::selectForZone()`: ninguna ruta lo usa (el hero va por `carouselForZone()`),
  pero es el contrato de rotación ponderada con sus propios tests; borrarlo eliminaría cobertura.
- `SecureFileUpload::delete()`: sin llamadas. No es un resto del módulo institucional sino una
  capacidad que hoy nadie invoca: al borrar un banner o una noticia su archivo queda huérfano en
  disco. Se deja anotado como defecto, no se borra.

L7 (usuario, verbatim): «has push, pr y merge, SecureFileUpload::delete() es viable usarlo ? si noes
asi eliminalo recuerdo que el borrado debe ser un softdelete, badge «Módulo de noticias en preparación»
elimina el badge.»

L8 (S7, decidido — el defecto de L6 no era un defecto): el borrado de banners y noticias es **soft
delete**, así que el archivo debe quedarse para que el registro se pueda restaurar. `delete()` no sólo
no tenía llamadas: no debía tenerlas. Se eliminó el método y el log de seguridad que arrastraba; sin
soft delete real (purgado definitivo) no hay nada que borrar hoy. El "archivo huérfano" deja de ser
deuda y pasa a ser la garantía de restauración.

L9 (S8, decidido): el badge vivía en el estado vacío del home, no en la sección pública de noticias.
Se quitó la línea y el estado vacío quedó con las dos frases que explican el momento. Test
`testTheEmptyHomeNoLongerClaimsTheNewsModuleIsInPreparation` (rojo antes, verde después).

L10 (S9, hecho): skill instalada con `npx skills add https://archify.si --skill archify --agent
opencode --global --copy --yes` en `~/.agents/skills/archify` (448 archivos copiados, sin symlinks).
Render de prueba: `node ~/.agents/skills/archify/bin/archify.mjs render workflow
examples/release-delivery.workflow.json /tmp/archify-smoke.html` → HTML autocontenido de 924 KB.
Desinstalación en un comando: `npx skills remove archify --agent opencode --global --yes` (o borrar la
carpeta). Nada quedó dentro del repositorio.
