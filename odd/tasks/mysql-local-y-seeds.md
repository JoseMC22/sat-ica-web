# MySQL local, validación del SQL de deploy y semillas seguras

Probar el kit SQL de cPanel ejecutándolo de verdad en un MariaDB local, vincular el proyecto por
`.env` y dejar las semillas listas para producción.

## Specs

S1. «instalamos mysql? y corremos los script y luego usamos el .env para vincular al proyecto y
probamos la BD»: instalar un MySQL/MariaDB local, ejecutar `database/mysql/00` → `05` sin errores,
apuntar el proyecto a esa base por `.env` y comprobar que la aplicación funciona contra ella.

S2. «para poder eliminar los seeds?»: `php artisan db:seed` deja la base lista para operar y nada más
—roles, permisos, la zona del hero y las páginas institucionales—; el contenido de ejemplo se carga
sólo a pedido.

## Tasks

| ID | Specs | Ruta | Commit |
| --- | --- | --- | --- |
| T1 | S1 | MariaDB portable fuera del repo, import `00`→`05`, `.env` a MySQL y verificación de la app | — |
| T2 | S1 | Arreglar `02_indexes.sql` (fallaba el import en phpMyAdmin y en el cliente) | `fix(deploy): el import de indices fallaba en phpMyAdmin` |
| T3 | S2 | `DatabaseSeeder` seguro para producción + documentación del MariaDB local | `chore(seeders): semillas seguras para produccion` |

## Log

L1 (usuario, verbatim): «estaba pensando si instalamos mysql? y corremos los script y luego usamos el
.env para vincular al proyecto y probamos la BD ? para poder eliminar los seeds?»

L2 (decidido): MariaDB 11.4.5 portable, fuera del repositorio, en `C:\Users\mcjos\tools\mariadb` con
datos en `mariadb-data` y puerto 3307 (no choca con un 3306 del sistema). Es el motor que corre cPanel
en hosting compartido y no necesita admin ni servicio de Windows.

L3 (hallazgo, S1): al importar de verdad, `02_indexes.sql` fallaba con `ERROR 1064`. El `DROP
PROCEDURE` del helper iba **después** de volver a `DELIMITER ;` pero seguía cerrando con `//`. El
runner propio (`scripts/deploy/sql/run.php`) lo toleraba por su separador, así que la validación por
estructura no lo detectaba; en phpMyAdmin habría fallado igual. Corregido y verificado importando dos
veces (6 índices compuestos, ningún procedimiento huérfano).

L4 (verificación, S1): la suite completa pasa contra MySQL — 208 tests / 1133 aserciones apuntando a
`sat_ica_test` (se confirmó consultando sus 23 tablas después de la corrida), igual que contra
SQLite. `migrate:status` sobre `sat_ica` responde todo «Ran». La app servida en `localhost:8000`
responde home 200 con el carrusel, `/noticias` vacía y `/admin/login` 200; un banner de prueba se
creó en MySQL, se renderizó en el hero y se borró al terminar.

L5 (hallazgo, S2): `php artisan db:seed` no creaba roles ni permisos — sólo lo hacían
`tests/TestCase.php` y el bootstrap de deploy— y además creaba un usuario `test@example.com`. Ahora
`DatabaseSeeder` siembra roles y permisos (idempotente), la zona del hero y las páginas
institucionales; el usuario de prueba se eliminó y el demo queda en `DemoContentSeeder`, explícito.
Verificado sobre MySQL: 5 roles, 27 permisos, 1 usuario (sólo el admin del SQL), 1 zona, 5 páginas, 0
artículos.

L6 (nota técnica): `php artisan serve` no propaga las variables `DB_*` exportadas al proceso hijo —
seguía leyendo SQLite aunque el padre tuviera MySQL. Para probar otro motor sin tocar `.env` sirve
`php -S 127.0.0.1:8002 -t public public/index.php`.
