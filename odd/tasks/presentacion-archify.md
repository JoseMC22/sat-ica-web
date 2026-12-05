# Material de presentación con Archify: sitio público y panel

Dos diagramas de arquitectura del sistema para mostrar a terceros cómo funciona el portal, generados
con la skill Archify ya instalada. Uno para el sitio público y otro para el panel de prensa.

## Specs

S1. «el primer diagrama sera de la pagina publica»: un `architecture` que muestre el recorrido del
visitante por el sitio público (home con carrusel del hero y teaser de noticias, listado y nota de
noticias, quiénes somos, normativa, transparencia, organigrama) y de dónde sale cada dato.

S2. «el segundo diagrama sera de los demas login, articles, banners, organigrama»: un `architecture`
del área de prensa: entrada por `/admin`, autenticación con 2FA, y los tres módulos (noticias,
banners, organigrama) con sus operaciones y lo que tocan.

S3. Los diagramas son material de presentación: HTML autocontenido, en español, legible en notebook,
sin dependencias de red al abrirlo. Nada del sitio público ni del código de la aplicación cambia.

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S1-S3 | Diagrama del sitio público (`docs/presentacion/01-sitio-publico.html`) | — |
| T2 | S1-S3 | Diagrama del panel de prensa (`docs/presentacion/02-panel.html`) | — |

## Log

L1 (usuario, verbatim): «ok usando archify generame diagrama de todo el proyecto el primer diagrama
sera de la pagina publica el segundo diagrama sera de los demas login, articles, banners, organigrama.»
