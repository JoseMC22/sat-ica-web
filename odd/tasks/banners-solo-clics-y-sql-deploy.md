# Sólo clics, roles del grupo de banners y SQL de despliegue

Cierre del módulo de publicidad: se descarta la medición de impresiones, el grupo de banners queda
para editor y admin, y se entrega el SQL listo para phpMyAdmin en cPanel.

## Specs

S1. «las impresiones no me sirven solo los clicks a los banners, eliminala si es necesario ese codigo
de impresiones»: se elimina la medición de impresiones completa — endpoint, método del controlador,
columna y toda métrica del panel que dependa de ella. El clic sigue contándose y sigue siendo el único
dato de rendimiento que el panel muestra.

S2. «el grupo de banners solo editor y admin deben existir como rol para editar»: sólo los roles
`editor` y `admin` acceden a los módulos de banners (listado, alta, edición, publicación y borrado).

S3. «generame archivos .sql para mi una base de datos en phpaadmin de mi cpanel, desde la ceracion de
la bd , tablas , sp necesarios ... listos para usarlos en la etapa de deploy»: archivos `.sql`
ejecutables en phpMyAdmin, en orden, que crean la base, las tablas y los objetos que el proyecto usa,
sin datos de prueba.

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S1 | Quitar impresiones (endpoint, método, columna, métricas y tests) | `refactor(banners): medir solo el clic` |
| T2 | S2 | Grupo de banners sólo editor y admin | `fix(rbac): banners solo para editor y admin` |
| T3 | S3 | Juego de `.sql` para phpMyAdmin/cPanel | `chore(deploy): sql listo para cpanel` |

## Log

L1 (usuario, verbatim): «la impresiones no me sirven solo los clicks a los banners, eliminala si es
necesario ese codigo de impresiones, el grupo de banners solo editor y admin deben existir como rol
para editar. luego de todo eso generame archivos .sql para mi una base de datos en phpaadmin de mi
cpanel, desde la ceracion de la bd , tablas , sp necesarios que se usaran para el proyecto ya que
actualmente solo esta usando datos de prueba.generame el sql o sqls listos para usarlos en la etapa
de deploy»

L2 (S1, hecho): se borró la medición de impresiones completa — `BannerTrackingController::impress()`
con su píxel 1×1, la ruta `banners/{banner}/img`, la columna (migración
`2026_12_07_000000_drop_impressions_from_banners_table` con guarda de ida y vuelta) y la métrica del
panel, que ahora muestra sólo clics (`Sin métricas todavía` cuando no hubo ninguno). El único dato de
rendimiento es el clic, que sigue pasando por `banners/{banner}/click`. Tests: la ruta de impresión se
fija como inexistente (404 + `Route::has`), la columna como ausente, y el contador de clics se
conserva.

L3 (S2, hecho y decidido): el grupo de banners autoriza sólo `editor` y `admin`. Con eso el rol
`publicidad` quedó sin ninguna pantalla: conservaba sus permisos pero al entrar rebotaba en 403.
Se lo sacó también de `User::canAccessPanel()`, así que ese rol ya no abre el panel; sus cuentas deben
pasarse a `editor` o `admin`. El rol y sus filas **no** se borraron (evitar borrar datos de roles sin
pedido explícito).

L4 (S3, hecho): el kit `database/mysql/` estaba escrito el 2026-12-02 y no conocía los módulos
nuevos. Se regeneró contra `database/migrations`: `00_create_database` (utf8mb4 + salvedad del prefijo
`cpuser_`), `01_schema` (23 tablas, banners sin `impressions` ni `cta_label`, articles con
`image_path`, 2FA, Spatie, audits, colas y caché de producción), `02_indexes`, `03_views`,
`04_procedures` (sólo `sp_auth_touch`, barrido de sesiones/caché/tokens; se quitaron los contadores de
vistas que dependían de tablas inexistentes) y `05_seed` (27 permisos, 5 roles con su matriz, la zona
`home-hero` y un admin de arranque que hay que cambiar en el primer login). Sin datos de prueba.
Verificación: diff de nombres de columna contra `PRAGMA table_info` de la base local (23/23 tablas, la
única diferencia era `banners.impressions`, que se quita a propósito), las 19 migraciones quedaron
reflejadas en la tabla `migrations` (así `migrate --force` responde «Nothing to migrate») y los 6
archivos pasan el separador de sentencias de `scripts/deploy/sql/run.php`. No hay servidor MySQL
local: el DDL se validó por estructura, no ejecutándolo.
