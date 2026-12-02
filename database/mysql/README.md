# Bootstrap de base de datos MySQL (cPanel) — SAT Ica

Este directorio contiene el kit completo para dejar la base de datos de
cPanel lista para el portal. **El esquema canónico es siempre
`php artisan migrate --force`** (las migraciones Laravel): estos scripts
cubren lo que artisan no cubre — índices de rendimiento, vistas del
contrato de publicación, procedimientos con validación server-side, y el
primer usuario administrador.

## Contenido

| Archivo | Qué hace |
|---|---|
| `01_schema.sql` | Espejo MySQL de las migraciones (para revisión o phpMyAdmin si no hay SSH). **No** es quien manda: si difiere, gana `artisan migrate`. |
| `02_indexes.sql` | Índices compuestos que usan las páginas públicas (listado de noticias, ventanas de publicación, búsqueda admin). Idempotente. |
| `03_views.sql` | Vistas `v_public_articles` y `v_public_documents`: el contrato de publicación (draft/published/futuro/soft-delete) escrito en la base misma. |
| `04_procedures.sql` | `sp_auth_touch` (higiene semanal de sesiones/cache vía cron cPanel), `sp_article_views` (contadores por día, sin IP), `sp_public_articles_paged` (paginado para reportes). |
| `../../database/seeders/Deploy/AdminUserSeeder.php` | Primer admin: recibe `ADMIN_EMAIL`/`ADMIN_PASSWORD` del entorno, hashea con **bcrypt** de Laravel, nunca guarda ni loguea el plaintext. |
| `../../scripts/deploy/mysql/bootstrap.sh` | Orquestador: corre 01→04 + seeders de roles + bootstrap de admin. |

## Orden de ejecución en cPanel

1. **cPanel > MySQL Databases**: crear la BD (ej. `cpaneluser_sat_ica`) y
   el usuario; apuntar las credenciales al `.env` del servidor (el kit
   `env.example` marca los campos EDIT).
2. **Con SSH/Terminal** (preferente):
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force          # esquema canónico
   php artisan db --file=database/mysql/02_indexes.sql --force
   php artisan db --file=database/mysql/03_views.sql --force
   php artisan db --file=database/mysql/04_procedures.sql --force
   php artisan db:seed --class=Database\\Seeders\\RolesAndPermissionsSeeder --force
   ADMIN_EMAIL=... ADMIN_PASSWORD=... php artisan db:seed --class=Database\\Seeders\\Deploy\\AdminUserSeeder --force
   ```
   o, todo junto: `./scripts/deploy/mysql/bootstrap.sh`
3. **Sin SSH** (solo phpMyAdmin): importar `01_schema.sql` → `02_indexes.sql`
   → `03_views.sql` → `04_procedures.sql`, y crear el admin con la misma
   UI de cPanel siguiendo `01_schema.sql` (columna `password` = hash
   bcrypt generado con `php artisan tinker --execute="echo bcrypt('...')"`).

## Seguridad

- El login NO se autentica contra el SQL Server de la empresa: hashes
  legacy MD5/SHA1 son rompibles offline y abriría la red interna.
- bcrypt/argon2id lo genera Laravel; en la BD solo vive el hash.
- `sp_auth_touch` y `sp_article_views` validan dentro del servidor y no
  exponen hashes ni PII.
- Después del deploy, vaciar `ADMIN_PASSWORD` del `.env`.
