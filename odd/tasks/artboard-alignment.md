# Artboard alignment — public pages match sat-ica-public

Every public page's body markup and classes must match its design artboard in `design/sat-ica-public/`, including the class names themselves (`.hero`, `.sec-head`, `.news-grid`, `.pagehead`, `.unit`, …). The `<header>` was already ported and verified (task mx2pg6rm-2-6ax6, all pass); heading/skip-link/footer stay as they are.

## Specs

- S1: User request, verbatim: «revisa en todas las paginas si hay una diferencia entre las classes del artboard y del original, todas deben ser igual al artboard».
- S2: Scope is page body only (`<main>` … `</main>`) of each view vs the equivalent artboard section. Header, skip-link and footer are out of scope (already aligned).
- S3: The project has a strict CSP (no inline style/script in views). Artboard CSS is ported into `resources/css/app.css` `@layer components`, swapping artboard hex vars for project tokens (`--brand-700` → `--color-brand-700`, etc.). No external URLs.
- S4: Artboard fixture text is not copied; dynamic Blade content (DB-driven titles, empty states, `<details>` folds, pagination labels) keeps real data while adopting artboard classes/structure.
- S5: Prioritized divergence map comes from explore task mx2pmwqj-3-mq0z (evidence file:line per table); port only classes each artboard's `<main>` actually references — artboard dead-code rules are skipped.

## Tasks

- T1 (S3,S5): Port artboard body CSS into `resources/css/app.css` `@layer components`. Commit.
- T2 (S1–S4): Home `resources/views/welcome.blade.php` ↔ `01-home-balanza.html`. Commit.
- T3 (S1–S4): `resources/views/news/index.blade.php` ↔ `08-noticias-index.html`. Commit.
- T4 (S1–S4): `resources/views/news/show.blade.php` ↔ `09-detalle-noticia.html`. Commit.
- T5 (S1–S4): `resources/views/about/show.blade.php` ↔ `02-quienes-somos.html`. Commit.
- T6 (S1–S4): `resources/views/org-chart/public.blade.php` (+ `_branch`) ↔ `04-organigrama.html`. Commit.
- T7 (S1–S4): `resources/views/about/normativa.blade.php` ↔ `05-normativa.html`. Commit.
- T8 (S1–S4): `resources/views/about/transparencia.blade.php` ↔ `06-transparencia.html`. Commit.
- T9 (S1–S3): Verification — `npm run build`, all 7 routes 200, exact-one `<header>`, artboard classes present in compiled CSS, shared components still render. Risk: item 3 → independent gentle-ai-verify.

## Log

- L1: User (verbatim): «revisa bien la etiqueta header del artboard tiene un div con las clases "wrap nav" id "header-nav". y el header tiene la class "js-collased". y en el proyecto no tiene eso porfavor has lo bien semejante al de artboard revisalo bien todo lo que este en la etiqueta header reemplazalo. elimina la etiqueta  header del original(proyecto) y reemplaza solo todo el contenido de la etiqueta header del artboard.» — applied + verified (all-pass).
- L2: User (verbatim): «ok ahora si pasa lo mismo con el tema del header que las clases no eran igual revisa en todas las paginas si hay una diferencia entre las classes del artboard y del original, todas deben ser iagual al artboard» — this feature.
- L3: Feature closed. Commits on feat/artboard-alignment: 010bf17 (T1 CSS + header), 59c1a61 (T2 home), 4cb52a2 (T3+T4 news), 08eb448 (T5-T8 about/org + OrgUnitTest fold patch), 507bfd8 (T9 parity test + this doc). Independent verification task mx2q37x3-9-vvf6: PASS (7 routes 200, class parity per artboard, 0 inline style/script, suite 23/23). Known deliberate gap: .grid3/.pill-card on /quienes-somos unused (DB has no per-card items, S4 fallback documented in about/show.blade.php).
