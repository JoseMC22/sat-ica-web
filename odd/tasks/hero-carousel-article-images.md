# Carrusel del hero con banners del admin e imágenes en noticias y organigrama

Segunda vuelta del pedido de publicidad pública: el banner va como **carrusel dentro del hero**
(alimentado por `admin/banners`), las tarjetas de noticias tienen que mostrar **imagen propia** y el
organigrama tiene que dejar de mostrar huecos cuando falta la foto del responsable.

## Specs

S1. «el banner de publicidad debe verse como un slide o carrusel, y las imagenes de admin/banners
deben alimentar ese carrusel, en la seccion hero».

S2. «el banner principal sera siempre el mismo que esta ahora»: el primer slide es siempre la
fotografía del frontis institucional. Los banners de la zona `home-hero` lo siguen en orden de
aparición (peso descendente, luego id), hasta cuatro.

S3. «los otros banners solo tenga el link "ver mas..." … y que se pueda editar el ver mas... ya
podriamos mandar a otras paginas fuera de nuestro proyecto»: cada banner tiene `cta_label` editable
(por defecto «Ver más…») y `link_url` puede apuntar a un sitio externo (http/https), que se abre en
pestaña nueva con `rel="noopener noreferrer"`; un destino interno se abre en la misma pestaña.

S4. El carrusel es accesible y no rompe la portada: pausa visible, pausa al pasar el mouse y al
enfocar con teclado, sin autoplay cuando el visitante pide movimiento reducido, sólo el slide activo
tiene su enlace enfocable, y sin JavaScript se ve el primer slide con su institucional intacto.

S5. «en los cards del apartado de noticias en la pagina publica deben verse imagenes de la noticia
en si»: la noticia tiene imagen propia (subida en el editor del panel), la tarjeta la muestra
recortada 16:9 con `loading="lazy"`, y sin imagen vuelve a la figura decorativa actual (nunca un
ícono de imagen rota).

S6. «en organigrama tmb me faltan imagenes»: la unidad sin foto muestra un avatar de iniciales con
color estable en lugar de un hueco, y el panel avisa qué formato conviene (1:1, mínimo 400×400).

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S1-S4 | Carrusel en el hero, `cta_label` en banners, orden estable en el servicio, JS del carrusel | `feat(public): carrusel de banners en el hero` |
| T2 | S5 | Columna de imagen en artículos, subida en el editor, figura de la tarjeta y de la nota | `feat(articles): imagen destacada de la noticia` |
| T3 | S6 | Avatar de iniciales en el organigrama y ayuda de formato en el formulario | `fix(orgchart): avatar de iniciales cuando falta la foto` |

## Log

L1 (usuario, verbatim): «esta mal reviertelo mejor. lo que quiero es y aocnsajeme en cosas de ux de
mi pedido: 1-el banner de publicidad debe verse como un slide o carrusel, y las imagenes de
admin/banners deben alimentar ese carrusel, en la seccion "hero". 2- veo que noticias si funciona
bien pero en los cards del apartado de noticias en la pagina publica deben verse imagenes de la
noticia en si. 3-en organigrama tmb me flatan imagenes.»

L2 (usuario, verbatim): «lo de stich es para generar imagenes solo imagenes que seran usadas para los
ejemplos sean reales, el html css js queda tal como esta ahora.»

L3 (verificación de Stitch): el MCP oficial (`https://stitch.googleapis.com/mcp`) expone 18
herramientas de diseño de pantallas y ninguna de generación de imágenes; Stitch no puede producir
las fotos de ejemplo. Las imágenes de ejemplo se resuelven con fotos reales de licencia libre y,
para las personas, con iniciales: nunca caras generadas con nombres de funcionarios.

L4 (decisión de UX): el carrusel va como fondo del hero (opción del usuario, no banda aparte), el
primer slide es el frontis fijo, `weight` pasa a leerse como orden de aparición y se limita a cuatro
banners más el frontis.

L5 (evidencia de resultado): suite completa **196 tests / 1079 aserciones** en verde, `pint --test`
limpio, `phpstan` 0 errores, `npm run build` verde. Capturas a 1440 px contra el servidor local:
slide 1 (frontis, «Ver más» oculto) y slide 2 (banner con su «Ver más…», dots con `aria-current`),
y `/noticias` con tres tarjetas con foto y tres con la figura decorativa, todas del mismo alto.

L6 (deudas y decisiones de esta entrega):
- La tarjeta usa `:has()` para el recorte 16:9 de la foto; en un navegador sin soporte cae a la caja
  base (mismo alto, `object-fit: cover`), sin distorsión.
- Reemplazar la foto de una noticia no borra el archivo anterior, igual que en banners: queda
  huérfano en `storage/app/public/articles` hasta que se decida una limpieza.
- `weight` del banner pasa a leerse como **orden de aparición** en el carrusel para la zona
  `home-hero`; el resto de las zonas sigue usando el sorteo ponderado de `selectForZone()`.
- El test `AdminArticleEditTest::testEditScreenOmitsTheFeaturedImageBlock` fijaba la regla vieja
  («Article no tiene columna de imagen»); se reemplazó por `testEditScreenOffersTheFeaturedImageControl`,
  que exige el control y el `enctype` del formulario.
- Para revisar con imágenes reales se adjuntaron tres fotos de licencia libre (picsum, 1200×675) a
  tres noticias de demo en la base local. No se versionan: viven en `storage/app/public/articles`.
- El organigrama ya tenía el fallback de iniciales (`org-chart/_branch.blade.php`): lo que falta son
  las fotos subidas, no código. No se cargan caras generadas con nombres de funcionarios.

L7 (verificación independiente): PASS en S1-S6 y en las dos migraciones (nullable, reversibles,
rollback y re-migrate observados sin tocar columnas ni filas existentes). Sin hallazgos de open
redirect, traversal ni tipos sin acotar en los caminos nuevos.

L8 (avisos resueltos tras la verificación, en `fix(public)`):
- Los enlaces del carrusel pasan por `banners/{banner}/click`, que revalida el esquema y recién
  entonces redirige: los clics ahora existen (318 → 319 observado) en lugar de quedar en cero.
- Los dots y el botón de pausa se ocultan hasta que el script marca el carrusel como listo, así que
  sin JavaScript no quedan controles muertos.
- Se corrigió el comentario del bloque `.newscard .fig` (decía que la figura decorativa conservaba
  los 150 px y la regla los reemplaza por la caja 16:9).
- El formulario de banners aclara que la zona «Home · hero» alimenta el carrusel de la portada y que
  las demás zonas todavía no se muestran en el sitio público.
- Se marcó como superada la spec S7 de `odd/tasks/admin-article-edit.md`, que afirmaba que `Article`
  no tiene columna de imagen.

L9 (deuda declarada, fuera de alcance): `AdminFormRequest::failedValidation()` responde siempre
422 JSON, así que un formulario de página completa (el alta de artículo del panel, o el de banners)
devuelve JSON crudo ante un error de validación en vez de volver con el error. Es previo a esta
feature y toca una clase base compartida: se reporta, no se cambia sin decidirlo aparte. El
seguimiento de impresiones del carrusel tampoco se cuenta (sólo clics): contar impresiones exigiría
que el navegador avise qué slide se vio.

L10 (usuario, verbatim): «la primera observacion es sobre noticias ejemplo, la noticia con tiutlo
"Calendario tributario de diciembre 2026: vencimientos del régimen general" en la seccion noticias del
home no se ve la imagen quiero que se muestre la imagen asi como se muestra en
http://localhost:8000/noticias como un preview algo asi».

L11 (resuelto): el teaser del home usa su propia tarjeta en `welcome.blade.php`, que no es el partial
del índice; tenía la figura decorativa fija en 150 px y ningún `<img>`. Ahora muestra la foto cuando
el artículo la tiene (`loading="lazy"`, marco interior de 28 px que ya definía el artboard) y la caja
se unificó a 16:9 en ambas ramas para que las tres tarjetas de la banda alineen. Con foto: primera y
tercera; la del medio conserva la figura decorativa. Test nuevo en `ArticleImageTest`
(`testTheHomeTeaserShowsThePhotographToo`, cuenta una sola figura decorativa).

L12 (usuario, verbatim): «en el admin/banners hay 2 banners que no deberian estar ya creo Noticias ·
sidebar y Transparencia · pie ya que los unicos banners deben ser las que se ven en hero».

L13 (resuelto): el carrusel del hero es la única superficie publicitaria que el sitio renderiza, así
que `BannerZonesSeeder` declara una sola zona (`home-hero`, 1280 × 320) y el resto quedó fuera: las
zonas `home-band`, `news-sidebar` y `transparency-foot` se eliminaron de la base local junto con sus
banners de demo. El admin agrupa por zona y ahora muestra un único grupo. El test
`testOnlyTheHeroZoneIsSeeded` fija la decisión; `AdminBannersZonesTest` y `AdvertisingModuleTest`
siguen creando sus propias zonas con factory, así que no dependen del seeder.

L14 (usuario, verbatim): «cuando estoy creando un banners el select de id "status" sus items deben ser
en español , ahora cuando subi la iamgen tipo webp y quise crear el banner me saleio este error:
Warning: File upload error - unable to create a temporary file in Unknown on line 0
{"message":"Los datos enviados no son v\u00e1lidos.","errors":{"image":["The image failed to upload."]}}»

L15 (diagnóstico del fallo de subida): reproducido con una sonda en `public/`: el proceso del servidor
tenía `sys_get_temp_dir()` = `C:\Windows` (no escribible) y `upload_tmp_dir` vacío, así que PHP
devolvía `UPLOAD_ERR_NO_TMP_DIR`. El servidor de desarrollo se había arrancado desde una shell con
`TMP`/`TEMP` POSIX. Se relanzó con `-d upload_tmp_dir` fijo y la sonda pasó de `upload error: 6` a
`upload error: 0`. No era el archivo, ni el formulario, ni la validación.

L16 (arreglado en el código): el select de estado del formulario de banners mostraba los valores
crudos; ahora usa `BannerController::STATUS_LABELS` (Borrador/Publicado/Vencido/Archivado) y el valor
almacenado sigue en inglés. Se agregaron los mensajes en español de `image.uploaded` e `image.image`.
Y el 422 JSON que vio el usuario era un defecto previo de `AdminFormRequest`: los formularios de
página completa (banners, unidades orgánicas, alta de artículos) ahora extienden `AdminPageRequest`,
que redirige de vuelta con la bolsa de errores salvo que el cliente pida JSON; los endpoints de
fragmento (`move`/`reorder` del organigrama, media) conservan el 422. Dos tests que fijaban el cuerpo
JSON para esos formularios se actualizaron: la propiedad (se rechaza y no se guarda nada) se mantiene.

L17 (usuario, verbatim): «las imagenes de los card de http://localhost:8000/admin/banners tmb quiero
que se vea las iamgenes como preview, otra cosa en eso 2 banners cuando se ven en el home no deberia
verse las letras de banner principal, no se aprecian estos banners.»

L18 (resuelto): dos cambios.
- El listado del panel pintaba un bloque degradado con el título y nunca la creatividad. El controller
  expone `imageUrl` (null si el archivo no existe) y la tarjeta lo usa como miniatura con
  `object-fit: cover`; el placeholder de marca queda sólo para el banner cuyo archivo se perdió.
- Sobre un banner, el texto institucional del hero (título, bajada, botones y panel de accesos) tapaba
  la creatividad. Ahora el carrusel marca `.is-banner-slide` en el hero cuando el slide es un banner:
  el bloque de texto se oculta (sin colapsar el alto, así no salta el layout) y la creatividad se
  muestra **completa** (`object-fit: contain` sobre azul institucional) con el velo de marca reducido,
  en vez de recortarse con `cover` bajo un degradado al 88 %. El frontis conserva su recorte y su velo.

L19 (spec superada): S2 («el banner principal será siempre el mismo que está ahora») queda sin efecto
por `odd/tasks/hero-principal-editable.md`: el primer slide sigue siendo el principal, pero su
fotografía, el título, la bajada y los dos botones ahora se editan en `admin/banner-principal`. La
rutina del carrusel (banners de `home-hero` detrás del primer slide, texto oculto cuando el slide es un
banner) no cambió.
