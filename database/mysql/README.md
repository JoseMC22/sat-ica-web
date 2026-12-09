# Kit SQL para cPanel / phpMyAdmin — SAT Ica

Archivos `.sql` ejecutables **en orden** que dejan una base MySQL/MariaDB de
cPanel con el esquema actual de la aplicación (`database/migrations` al
2026-12-06), sin datos de prueba: solo los roles, la zona publicitaria y un
administrador de arranque.

- Motor: **InnoDB**, `utf8mb4` / `utf8mb4_unicode_ci` (acentos y eñes correctos).
- Sin `banners.impressions` (S1: el clic es la única métrica) y sin
  `banners.cta_label`.
- El dueño del esquema sigue siendo `php artisan migrate --force`; este kit es su
  espejo ejecutable. Tras el import ambos coinciden (ver paso 6).

## Orden de ejecución (phpMyAdmin)

| # | Archivo | ¿Obligatorio? |
|---|---|---|
| 0 | `00_create_database.sql` | Solo si la base **no** existe todavía |
| 1 | `01_schema.sql` | Sí |
| 2 | `02_indexes.sql` | Opcional (rendimiento) |
| 3 | `03_views.sql` | Opcional (reportes) |
| 4 | `04_procedures.sql` | Opcional (mantenimiento) |

Los pasos 0 a 4 crean **sólo estructura**: el proyecto no trae seeders ni datos
de ejemplo. La matriz de roles y permisos la crea después
`php artisan migrate --force` y la primera cuenta administrativa, `php artisan
admin:create`.

### Paso 0 — la base de datos y el prefijo `cpuser_`

En cPanel la base normalmente **ya existe**: se crea en
`cPanel > Bases de datos MySQL®`, y cPanel le pone el prefijo de la cuenta
(`cpuser_sat_ica`) y crea el usuario con sus privilegios.

- Si ya existe (caso habitual): **sáltate el paso 0**. Ya está.
- Si importas `00_create_database.sql` igualmente, no rompe nada: usa
  `CREATE DATABASE IF NOT EXISTS`, así que solo emite un aviso de "ya existe".
- Si el usuario de cPanel no tiene permiso `CREATE`, MySQL responderá
  `Access denied`; también es normal: significa que la base se crea desde la UI
  de cPanel, no por SQL.

### Pasos 1–5 en phpMyAdmin

Para cada archivo, en este orden:

1. Entra a `cPanel > phpMyAdmin`.
2. Selecciona la base en la columna izquierda (la de la app, p. ej.
   `cpuser_sat_ica`).
3. Pestaña **Importar** (*Import*).
4. **Choose File** → selecciona el `.sql`.
5. Formato `SQL`, conjunto de caracteres `utf-8`, y pulsa **Continuar**
   (*Go* / *Import*).
6. Verifica el mensaje verde de éxito y sigue con el archivo siguiente.

No hace falta pegar el contenido a mano: los archivos ya traen `SET NAMES
utf8mb4`, `DELIMITER` y `CREATE TABLE IF NOT EXISTS`, así que un reintento
tras un error no duplica tablas.

### Alternativa con SSH / Terminal (sin phpMyAdmin)

```bash
php scripts/deploy/sql/run.php \
    database/mysql/01_schema.sql \
    database/mysql/02_indexes.sql \
    database/mysql/03_views.sql \
    database/mysql/04_procedures.sql
```

`run.php` usa las credenciales del `.env`, entiende bloques `DELIMITER`
(procedimientos) y muestra `OK: <archivo> (N sentencias)`.

Si en cambio tienes artisan, el camino normal es
`./scripts/deploy/mysql/bootstrap.sh`: ese script usa `php artisan migrate
--force` para el esquema **y la matriz de roles y permisos**, y `php artisan
admin:create` para la primera cuenta. Por eso **no** debe combinarse con
`01_schema.sql` (crearía las tablas dos veces) ni se necesita ningún archivo de
datos: no hay seeders ni base de ejemplo que importar.

## Qué hace cada archivo

### `00_create_database.sql`
Crea la base vacía con `utf8mb4` / `utf8mb4_unicode_ci`. Cambia el nombre
`sat_ica` por el real antes de importarlo si lo usas. No incluye `USE`: en
phpMyAdmin eliges la base en la barra izquierda.

### `01_schema.sql`
Todas las tablas de la aplicación, traducidas 1:1 de `database/migrations`:

- `users` (con las columnas 2FA), `password_reset_tokens`, `sessions`
- `permissions`, `roles`, `model_has_permissions`, `model_has_roles`,
  `role_has_permissions` (Spatie)
- `audits` (owen-it/laravel-auditing)
- `categories`, `articles` (con `image_path`)
- `banner_zones`, `banners` (sin `impressions` ni `cta_label`, con `clicks`)
- `org_units`, `about_pages`, `legal_documents`, `transparency_items`
- `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks`
- `migrations`, con las migraciones actuales marcadas como aplicadas (19 al
  2026-12-07, incluidas las que añaden y quitan `cta_label` y la que quita
  `impressions`)

Los tipos, `DEFAULT`, nulabilidad, índices y **nombres de las claves foráneas**
son los que genera Laravel (p. ej. `articles_user_id_foreign`), para que una
migración futura pueda eliminarlas por nombre. Nota: `articles.category_id`
tiene índice pero **no** clave foránea, igual que en la migración (integridad
por validación del request).

### `02_indexes.sql` (opcional)
Índices compuestos para las consultas reales (listado público de noticias,
rotación de banners, `banners:expire`, panel de auditoría, portal de
transparencia, normativa). Es idempotente: un procedimiento auxiliar
`satica_add_index` consulta `information_schema` antes de crear cada índice y
se elimina al final; **no queda ningún procedimiento de este archivo**. Si
prefieres la base idéntica a las migraciones, sáltalo.

### `03_views.sql` (opcional)
- `v_public_articles`: contrato del listado público (publicado, `published_at`
  no futuro, no borrado lógico, sin foto nula).
- `v_public_documents`: normativa legal + transparencia en una sola lectura
  (`published`, `published_at` no futuro, no borrado lógico).

La aplicación **no** lee estas vistas (usa Eloquent); son para el administrador
de la base y para reportes.

### `04_procedures.sql` (opcional)
Solo un procedimiento: `sp_auth_touch`, la limpieza de las tablas operativas
que en hosting compartido viven en MySQL porque no hay Redis:

- `sessions` con más de 120 min de inactividad (`SESSION_LIFETIME`),
- `cache` y `cache_locks` vencidas,
- `password_reset_tokens` con más de 2 h (el TTL real de un token es 60 min).

Se ejecuta a demanda o por cron:

```bash
# cron de cPanel, una vez al día (ajusta la ruta y el PHP de la cuenta)
0 3 * * * /usr/local/bin/php /home/cpuser/sat-ica/artisan tinker --execute="DB::statement('CALL sp_auth_touch()');" >/dev/null 2>&1
```

o simplemente `CALL sp_auth_touch();` en la pestaña SQL de phpMyAdmin.

**Lo que no hay aquí, a propósito:**

- **Expirar banners** no es un procedimiento: la lógica es
  `php artisan banners:expire`, que cambia el estado pasando por el modelo para
  que la auditoría registre quién y cuándo. Un `UPDATE` en SQL lo saltaría.
- **Contar clics** no es un procedimiento: `BannerTrackingController` incrementa
  el contador agregado `clicks` en la fila del banner.
- **Contar visitas de noticias** no existe: la aplicación no mide vistas de
  artículos y el esquema no tiene tabla para ello (los antiguos
  `article_view_counters` / `sp_article_views` se eliminaron por eso).

### Roles, permisos y la primera cuenta

El proyecto no trae seeders ni datos de ejemplo. Lo único que la aplicación
necesita para autorizar lo crea la migración
`2026_12_09_000000_insert_roles_and_permissions`: 27 permisos y 5 roles
(`super-admin`, `admin`, `editor`, `author`, `publicidad`) con la matriz de
`SECURITY.md` (S2: banners para `editor`, `admin` y `publicidad`;
`banners.track` incluido), `guard_name = 'web'`. `php artisan migrate --force`
la deja aplicada y es idempotente.

La cuenta administrativa no se siembra: se crea a mano una sola vez

```bash
php artisan admin:create --email=tu.correo@sat-ica.gob.pe \
    --password='UnaClaveLarga12+' --role=admin
```

La clave se guarda sólo como hash bcrypt. Re-ejecutarlo actualiza la clave y
añade el rol, sin quitar nada.

Y nada de contenido: ni la zona `home-hero`, ni el hero cargado, ni categorías,
ni páginas institucionales. Todo eso se crea desde el panel.

## Después del import (obligatorio)

1. **Apunta la aplicación a la base.** En el `.env` del servidor:
   `DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE` (con el prefijo
   `cpuser_`), `DB_USERNAME`, `DB_PASSWORD`.
2. **`APP_KEY`.** Si el `.env` del servidor no la tiene:
   `php artisan key:generate --force` (sin ella no funcionan sesiones, 2FA ni
   enlaces firmados).
3. **Confirma que no hay migraciones pendientes:**
   ```bash
   php artisan migrate --force
   ```
   Debe responder **`Nothing to migrate`**. Si intenta crear tablas, el
   `01_schema.sql` importado no es el de este kit (o se importó en otra base).
4. **Enlaces de almacenamiento** para las imágenes y documentos:
   ```bash
   php artisan storage:link
   ```
5. **Cambia la contraseña del administrador.** Inicia sesión en `/admin` con
   `admin@example.com` / `CambiarEstaClave123!`, cámbiala de inmediato (y el
   correo) desde el perfil, y completa el **2FA** que el panel exige en el
   primer acceso. Nunca dejes ese marcador de posición en producción.
6. **Caché** limpia y optimizada:
   ```bash
   php artisan optimize:clear && php artisan optimize
   ```
7. (Opcional, si lo usas) ejecuta `CALL sp_auth_touch();` una vez para
   comprobar que el procedimiento está instalado.

## Verificación rápida del esquema

Para comparar esta base con el `.sql` (columnas por tabla):

```sql
SELECT table_name, column_name, column_type, is_nullable, column_default
FROM information_schema.columns
WHERE table_schema = DATABASE()
ORDER BY table_name, ordinal_position;
```

Cualquier diferencia real entre esa salida y `01_schema.sql` significa que falta
`php artisan migrate --force`: las migraciones son la verdad, el kit la copia.
