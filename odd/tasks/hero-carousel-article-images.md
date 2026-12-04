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
