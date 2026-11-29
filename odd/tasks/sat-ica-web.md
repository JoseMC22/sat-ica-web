# SAT Ica - Sitio Web Institucional

## Specs

**S1** Sitio web institucional del SAT Ica (Superintendencia de Administración Tributaria de Ica) con módulos: Artículos, Noticias, Publicidad, Organigrama, Quiénes Somos.

**S2** Panel de administración con autenticación 2FA, control de acceso basado en roles (RBAC), y auditoría completa de acciones (audit trail).

**S3** Hardening de seguridad obligatorio: CSP estricta con nonces, HSTS, X-Frame-Options: DENY, X-Content-Type-Options: nosniff, Referrer-Policy: strict-origin-when-cross-origin, Permissions-Policy restrictiva, rate limiting agresivo, validación estricta de entrada/salida, sanitización XSS, protección CSRF en todos los formularios.

**S4** Despliegue en cPanel hosting compartido con soporte Node.js y Laravel. Configuración SSL/TLS (Let's Encrypt), headers de seguridad en .htaccess / Apache, backups automatizados.

**S5** Frontend institucional accesible (WCAG 2.1 AA), responsive, sin JavaScript inline, usando HTMX + Alpine.js para interactividad mínima y segura, nonces CSP en scripts permitidos.

**S6** Repositorio GitHub en cuenta `JoseMC22` con rama `main` protegida, CI/CD básico (tests, lint, security audit), y documentación de despliegue y respuesta a incidentes.

**S7** Módulo de artículos/noticias: CRUD completo, categorías, etiquetas, estados (borrador/publicado/archivado), imágenes optimizadas (WebP), slugs SEO, programación de publicación.

**S8** Módulo de publicidad: gestión de banners/anuncios con fechas de inicio/fin, zonas de visualización, tracking de impresiones/clics (anonimizado), rotación ponderada.

**S9** Módulo organigrama: estructura jerárquica editable (drag-and-drop en admin), cargos, dependencias, foto opcional, versión pública de solo lectura.

**S10** Módulo "Quiénes Somos": misión, visión, valores, historia, equipo directivo, normativa legal, transparencia (ley de acceso a la información).

## Tasks

| ID | Specs | Route | Commit |
|----|-------|-------|--------|
| T1 | S1,S6 | Init repo, GitHub remote, README, .gitignore, LICENSE | feat: init repository |
| T2 | S3 | Laravel 11 install, config seguridad (CSP middleware, rate limiter, validation rules) | feat: laravel security hardening |
| T3 | S2,S3 | Auth 2FA (Laravel Breeze + laravel-two-factor), RBAC (spatie/laravel-permission), Audit (owen-it/laravel-auditing) | feat: admin auth & audit |
| T4 | S5 | Frontend base: layout, CSP nonces, HTMX/Alpine, TailwindCSS, componentes accesibles | feat: frontend foundation |
| T5 | S7 | Módulo Artículos/Noticias: models, migrations, controllers, requests, policies, views admin + public | feat: articles & news module |
| T6 | S8 | Módulo Publicidad: banners, zonas, tracking anonimizado, scheduler expiración | feat: advertising module |
| T7 | S9 | Módulo Organigrama: árbol jerárquico, nested sets/closure table, drag-drop admin (SortableJS), vista pública | feat: organizational chart |
| T8 | S10 | Módulo Quiénes Somos: páginas estáticas editables, transparencia, normativa | feat: about module |
| T9 | S4 | Config cPanel: .htaccess headers, SSL, queue worker, scheduler cron, storage link, optimizaciones | feat: cpanel deployment config |
| T10 | S3,S6 | Tests: Pest (unit/feature), security audit (npm audit, composer audit), CI GitHub Actions | feat: tests & CI |
| T11 | S6 | Docs: README, DEPLOY.md, SECURITY.md, INCIDENT_RESPONSE.md, CHANGELOG.md | feat: documentation |

## Log

**L1** Usuario solicita sitio web institucional SAT Ica con módulos: artículos, noticias, publicidad, organigrama, quiénes somos. Enfasis en ciberseguridad por hackeo previo. Hosting cPanel con Node.js y Laravel. Repositorio en GitHub usuario JoseMC22. Domina ambos frameworks.

**L2** Decisión: Laravel 11 sobre Node.js. Razones: ecosystem de seguridad maduro (CSP, rate limiting, validation, auth 2FA, audit trail out-of-the-box), despliegue cPanel Laravel bien documentado, panel admin (Filament) robusto, mantenimiento a largo plazo más sencillo para sitio institucional con contenido dinámico.

**L3** Arquitectura seguridad: Defense in depth - WAF (Cloudflare si disponible), CSP nivel 3 con nonces, rate limiting por IP/user, validación estricta FormRequest, sanitización HTML Purifier, cookies SameSite=Strict, HTTPS only, headers hardening, audit trail inmutable, 2FA obligatorio admin, backups cifrados offsite.