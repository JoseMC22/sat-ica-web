# SAT Ica - Sitio Web Institucional

> **Superintendencia de Administración Tributaria de Ica**  
> Sitio web institucional con hardening de seguridad tras incidente de hackeo previo.

## 🖥️ Levantar la página web en local (verificado)

Guía exacta, probada paso a paso en esta misma máquina (Windows 11, PHP 8.3, Composer 2.11, Node 26).
Ejecutar todo desde la raíz del proyecto.

### Requisitos locales

- **PHP 8.3+** con extensiones: mbstring, openssl, pdo_sqlite (o pdo_mysql), fileinfo, gd/imagick, zip, intl
- **Composer 2.x**
- **Node.js 20+** y npm
- No requiere Docker para desarrollo local (usa SQLite en memoria para tests y un `.env` local)

### Pasos (de primera vez)

```bash
# 1. Dependencias PHP
composer install

# 2. Dependencias JS
npm install

# 3. Entorno y APP_KEY
copy .env.example .env      # Linux/mac: cp .env.example .env
php artisan key:generate

# 4. Base de datos local (SQLite por defecto en desarrollo)
#    - crear el archivo vacío si es la primera vez
type nul > database\database.sqlite   # Linux/mac: touch database/database.sqlite
php artisan migrate

# 5. Enlace public/storage (una sola vez)
php artisan storage:link

# 6. ¡IMPORTANTE! Compilar assets ANTES de servir,
#    el layout hace @vite incondicional (CSP: cero JS/CSS inline):
npm run build

# 7. Levantar el servidor
php artisan serve
# → http://127.0.0.1:8000
```

### Pasos (re-levantar en sesiones siguientes)

```bash
npm run build        # solo si cambiaste resources/js o resources/css
php artisan serve    # http://localhost:8000
```

> Usá **`http://localhost:8000`**, no `127.0.0.1:8000`: el CSP declara `img-src 'self'` y las
> imágenes se publican con `APP_URL`, así que con otro host el navegador las bloquea (banners y fotos
> de noticias se ven rotos aunque el archivo exista).
>
> Si al subir una imagen aparece `file upload error - unable to create a temporary file`, el proceso
> del servidor quedó sin directorio temporal escribible (pasa al lanzarlo desde shells que exportan
> rutas POSIX en `TMP`/`TEMP`). Arrancalo desde PowerShell o con el directorio fijo, **desde
> `public/`**:
>
> ```bash
> cd public
> php -d upload_tmp_dir="C:/Users/<usuario>/AppData/Local/Temp" -S 127.0.0.1:8000 \
>     ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
> ```

### Verificación rápida (lo que se comprobó el día de hoy)

| URL | Estado esperado |
|-----|------------------|
| `http://127.0.0.1:8000/` | 200, `lang="es"`, skip-link, CSP con nonce |
| `http://127.0.0.1:8000/organigrama` | 200, árbol legible sin JS |
| `http://127.0.0.1:8000/quienes-somos` | 200, secciones misión/visión/valores/historia |
| `http://127.0.0.1:8000/normativa` | 200, agrupada por tipo |
| `http://127.0.0.1:8000/transparencia` | 200 |
| `http://127.0.0.1:8000/login` | 302 → filamanim admin |
| `http://127.0.0.1:8000/admin` | 302 → login Filament (con 2FA tras login) |

Además, las respuestas llevan los headers de seguridad:
`Content-Security-Policy` con `nonce-*`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` (ver `tests/Security/SecurityHeadersTest.php`).

### Panel de administración

- URL: `http://127.0.0.1:8000/admin`
- Login con usuario + contraseña + **2FA obligatorio** para roles `super-admin`/`admin`.
- Los 5 roles de panel (`super-admin, admin, editor, author, publicidad`) y sus 27 permisos los crea la migración `2026_12_09_000000_insert_roles_and_permissions`: `php artisan migrate` es todo lo que hace falta. El rol `transparencia` ya no existe: se retiró junto con el módulo institucional del panel.
- El módulo de banners admite **sólo `editor` y `admin`**. El rol `publicidad` conserva sus permisos pero ya no abre ninguna pantalla, así que tampoco entra al panel (`User::canAccessPanel`): una cuenta con ese rol debe reasignarse a `editor` o `admin` antes de desplegar.
- Al desplegar sobre una base que **ya existía**, el rol `transparencia` y los permisos `pages.view`/`pages.edit` quedan como filas huérfanas que no otorgan nada. Reasignar antes del despliegue las cuentas que los tuvieran (quedan sin acceso al panel si no) y borrar las filas:

  ```sql
  -- Cuentas con el rol retirado (revisarlas una por una antes de tocar nada)
  SELECT u.id, u.email FROM users u
    JOIN model_has_roles m ON m.model_id = u.id AND m.model_type = 'App\\Models\\User'
    JOIN roles r ON r.id = m.role_id WHERE r.name = 'transparencia';

  -- Pasarlas a editor (o admin) y quitarles el rol viejo
  -- UPDATE model_has_roles / asignar desde el panel con el rol nuevo

  DELETE FROM role_has_permissions WHERE permission_id IN (SELECT id FROM permissions WHERE name LIKE 'pages.%');
  DELETE FROM permissions WHERE name LIKE 'pages.%';
  DELETE FROM model_has_roles WHERE role_id IN (SELECT id FROM roles WHERE name = 'transparencia');
  DELETE FROM role_has_permissions WHERE role_id IN (SELECT id FROM roles WHERE name = 'transparencia');
  DELETE FROM roles WHERE name = 'transparencia';
  ```

  En el entorno local ya se hicieron el reasignado (no había cuentas) y la limpieza: la base quedó con `admin, author, editor, publicidad, super-admin` y `editor` con 15 permisos.
- Para el primer login de admin: crear un usuario y asignar rol + secret TOTP;
  ver `tests/Security/AuthTwoFactorTest.php` para el flujo esperado.

### Medidas de imagen recomendadas

El límite de subida es 5 MB y el sitio convierte todo a WebP (calidad 85, sin metadatos). Cargar por
debajo del mínimo se ve pixelado; cargar por encima del recomendado sólo pesa más.

| Uso | Dónde se sube | Recomendado | Mínimo | Proporción |
|---|---|---|---|---|
| Banner del carrusel de portada | `/admin/banners` | 1920 × 480 px | 1280 × 320 px | 4:1 |
| Foto de la noticia (tarjeta y nota) | `/admin/articles/{id}/edit` | 1600 × 900 px | 1200 × 675 px | 16:9 |
| Retrato del responsable del organigrama | `/admin/org-units` | 800 × 800 px | 400 × 400 px | 1:1 |

Formatos aceptados: JPG, PNG y WebP. Para fotos, JPG o WebP; para logos con transparencia, PNG.

### Notas de operacion

- **Subida de imágenes y `php artisan serve`**: el comando limpia el entorno del proceso PHP hijo
  (`ServeCommand::$passthroughVariables`: sólo pasan `APP_ENV`, `PATH`, `SYSTEMROOT`…). Sin `TMP` ni
  `TEMP`, PHP en Windows usa `C:\Windows` como directorio temporal, que no es escribible, y **toda**
  subida llega como `UPLOAD_ERR_NO_TMP_DIR` (error 6): el formulario responde «la imagen no se pudo
  subir» aunque pese 384 KB. Arrancá el servidor con `php artisan serve --no-reload` (deja pasar el
  entorno) o con el `php -S … -d upload_tmp_dir=…` de más arriba. El aviso de peso y formato ahora
  aparece al elegir el archivo, antes de enviar el formulario.

- El layout requiere `public/build/manifest.json`: si dejas sin `npm run build`, **todas las páginas van a 500** con `ViteManifestNotFoundException`.
- Modo desarrollo con recarga en vivo: `npm run dev` (Vite dev server) en una terminal y `php artisan serve` en otra.
- Los banners/zonas no existen por defecto: créalos desde el panel (módulo Publicidad) para ver la rotación en la home.
- Expiración de banners: `php artisan banners:expire` (también corre diario vía scheduler).
- Sin datos de ejemplo: el proyecto **no trae seeders**. `php artisan db:seed` no escribe nada y la base queda como una instalación nueva — sin páginas institucionales, sin zona publicitaria, sin categorías y sin hero cargado. Ese contenido se crea desde el panel. La cuenta administrativa se crea a mano con `php artisan admin:create --email=... --password=...` (mínimo 12 caracteres).

### Base de datos local con MariaDB

El desarrollo corre sobre MariaDB 11.4 portable, **fuera del repositorio**, para probar el mismo motor que hay en cPanel:

| Qué | Dónde |
|---|---|
| Servidor | `C:\Users\mcjos\tools\mariadb` |
| Datos | `C:\Users\mcjos\tools\mariadb-data` |
| Puerto | `3307` (no choca con el 3306 de una instalación del sistema) |
| Base de desarrollo | `sat_ica`, importada con `database/mysql/00` → `05` |
| Base de la suite | `sat_ica_test`, la crea y migra sola cada corrida |
| Usuario de la app | `satica` |

Arrancar el servidor (dejarlo en su propia consola):

```bash
cd /c/Users/mcjos/tools
./mariadb/bin/mysqld.exe --datadir=C:/Users/mcjos/tools/mariadb-data \
  --port=3307 --bind-address=127.0.0.1 --console
```

Apagarlo: `./mariadb/bin/mariadb-admin.exe -u root -proot -P 3307 shutdown`.

Si el servidor está apagado la app falla con «SQLSTATE[HY000] [2002]»: no es un problema de la aplicación, es que falta levantar MariaDB. Para volver a SQLite, en el `.env`: `DB_CONNECTION=sqlite` y `DB_DATABASE` con la ruta absoluta de `database/database.sqlite`.

Comprobar que el SQL de deploy quedó bien aplicado:

```bash
/c/Users/mcjos/tools/mariadb/bin/mariadb.exe -u satica -psatica -P 3307 -h 127.0.0.1 sat_ica -e 'SHOW TABLES'
php artisan migrate:status    # todo «Ran», nada pendiente
```
- Contenido de Quiénes Somos: el seeder crea 5 páginas **sin publicar**. El módulo del panel que las editaba (páginas institucionales, normativa y transparencia) se retiró: ese contenido hoy solo se carga por datos (seeder o base de datos), no desde el panel.
## 🎯 Objetivo

Portal web institucional robusto y seguro para el SAT Ica, con módulos de gestión de contenido (artículos, noticias, publicidad), organigrama interactivo, y sección de transparencia/quiénes somos. **La seguridad es la prioridad absoluta** tras el incidente anterior.

## 🛡️ Arquitectura de Seguridad (Defense in Depth)

| Capa | Implementación |
|------|----------------|
| **WAF/Edge** | Cloudflare (recomendado) - WAF, DDoS, Bot Management |
| **Transport** | TLS 1.2/1.3, HSTS preload, certificados Let's Encrypt |
| **Application** | CSP Level 3 con nonces, Rate Limiting agresivo, Validación estricta |
| **Framework** | Laravel 11 + middleware seguridad, HTML Purifier, CSRF tokens |
| **Auth** | 2FA obligatorio (TOTP), RBAC (spatie/laravel-permission) |
| **Audit** | Audit trail inmutable (owen-it/laravel-auditing), logs estructurados |
| **Data** | Sanitización XSS, Prepared statements, Encriptación campos sensibles |
| **Ops** | Backups cifrados offsite, monitoreo alertas, runbook incidentes |

## 📦 Stack Tecnológico

- **Backend**: Laravel 11 (PHP 8.3+)
- **Admin Panel**: Filament v3 (panel admin moderno, seguro, extensible)
- **Auth 2FA**: laravel-two-factor-authentication
- **Permissions**: spatie/laravel-permission
- **Auditing**: owen-it/laravel-auditing
- **Frontend**: TailwindCSS + HTMX 2.0 + Alpine.js (sin JS inline, CSP compatible)
- **HTML Sanitization**: HTMLPurifier
- **Image Optimization**: intervention/image (WebP, responsive)
- **Testing**: Pest PHP (unit, feature, security)
- **CI/CD**: GitHub Actions (tests, lint, security audit, deploy)
- **Deployment**: cPanel (Node.js app selector / Laravel), .htaccess hardening

## 📁 Estructura de Módulos

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # Panel administración (Filament resources)
│   │   └── Public/         # Controladores frontend público
│   ├── Middleware/         # CSP, SecurityHeaders, RateLimit, Audit
│   └── Requests/           # FormRequests con validación estricta
├── Models/
│   ├── Article.php         # Artículos/Noticias
│   ├── Category.php        # Categorías
│   ├── Tag.php             # Etiquetas
│   ├── Banner.php          # Publicidad/Banners
│   ├── Zone.php            # Zonas de publicidad
│   ├── OrgChart.php        # Organigrama (closure table)
│   ├── Page.php            # Páginas estáticas (Quiénes Somos)
│   └── AuditLog.php        # Auditoría personalizada
├── Policies/               # Políticas de autorización
├── Services/               # Lógica de negocio (Publicidad, Organigrama, etc.)
└── Observers/              # Eventos de modelo para auditoría
```

## 🚀 Instalación Local (producción/staging)

> **Nota:** la guía paso a paso para levantar y probar la web en tu máquina está arriba, en “Levantar la página web en local (verificado)”. Esta sección documenta la instalación completa para un servidor.

### Requisitos
- PHP 8.3+
- Composer 2.6+
- Node.js 20+ & npm
- MySQL 8.0+ / MariaDB 10.6+
- Redis (opcional, para colas/cache)

### Pasos

```bash
# 1. Clonar repositorio
git clone https://github.com/JoseMC22/satica-web.git
cd satica-web

# 2. Instalar dependencias PHP
composer install

# 3. Instalar dependencias JS
npm install

# 4. Configurar entorno
cp .env.example .env
php artisan key:generate

# 5. Configurar .env (ver sección Configuración)

# 6. Migraciones (esquema y matriz de roles/permisos; sin seeders)
php artisan migrate

# 7. Storage link
php artisan storage:link

# 8. Compilar assets
npm run build

# 9. Servidor local
php artisan serve
```

## ⚙️ Configuración Crítica (.env)

```env
# APP
APP_ENV=production
APP_DEBUG=false
APP_URL=https://satica.gob.pe
APP_TIMEZONE=America/Lima

# SECURITY - OBLIGATORIO
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=strict
SANCTUM_STATEFUL_DOMAINS=satica.gob.pe

# CSP Nonce (generado automáticamente por middleware)
CSP_NONCE_ENABLED=true

# RATE LIMITING
RATE_LIMIT_LOGIN=5,1          # 5 intentos por minuto
RATE_LIMIT_ADMIN=30,1         # 30 req/min admin
RATE_LIMIT_API=60,1           # 60 req/min API
RATE_LIMIT_PUBLIC=120,1       # 120 req/min público

# DATABASE
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sat_ica
DB_USERNAME=sat_ica_user
DB_PASSWORD=*****             # USAR CONTRASEÑA FUERTE, GENERADA

# REDIS (colas, cache, sessions)
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=*****
REDIS_PORT=6379

# MAIL (para 2FA, notificaciones, alertas seguridad)
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=alertas@satica.gob.pe
MAIL_PASSWORD=*****
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=alertas@satica.gob.pe
MAIL_FROM_NAME="SAT Ica Seguridad"

# BACKUP (spatie/laravel-backup)
BACKUP_DISK=s3                # O sftp, dropbox, etc.
BACKUP_S3_BUCKET=satica-backups
BACKUP_S3_KEY=*****
BACKUP_S3_SECRET=*****
BACKUP_S3_REGION=us-east-1

# MONITORING
PULSE_ENABLED=true
TELESCOPE_ENABLED=false       # Solo development/staging
```

## 🔐 Hardening Checklist (Pre-Deploy)

- [ ] `APP_DEBUG=false` y `APP_ENV=production`
- [ ] `APP_KEY` rotada y segura (32 chars base64)
- [ ] Base de datos: usuario dedicado, permisos mínimos, SSL habilitado
- [ ] HTTPS forzado: `SESSION_SECURE_COOKIE=true`, HSTS en .htaccess
- [ ] CSP activada: nonces en scripts, `script-src 'nonce-...'`, `style-src 'nonce-...'`
- [ ] Rate limiting configurado en todas las rutas
- [ ] 2FA obligatorio para **todos** usuarios admin
- [ ] Permisos RBAC: principio de menor privilegio
- [ ] Auditoría: todos los modelos críticos auditados
- [ ] Backups: programados, cifrados, offsite, test de restauración mensual
- [ ] Logs: estructurados (JSON), rotación, envío a SIEM/log aggregator
- [ ] Headers seguridad: `.htaccess` / Apache config (ver `DEPLOY.md`)
- [ ] Archivos sensibles fuera de `public/`: `.env`, `storage/`, `bootstrap/cache/`
- [ ] `public/storage` es symlink, no carpeta real
- [ ] Composer: `composer install --no-dev --optimize-autoloader --no-interaction`
- [ ] NPM: `npm run build` (producción, minificado, hashes)
- [ ] Permisos archivos: `755` dirs, `644` files, `storage/` `bootstrap/cache/` writable por www-data
- [ ] Deshabilitar funciones PHP peligrosas en `php.ini`: `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen`, `curl_exec`, `curl_multi_exec`, `parse_ini_file`, `show_source`

## 🧪 Testing

```bash
# Tests unitarios y de característica
./vendor/bin/pest

# Tests con coverage
./vendor/bin/pest --coverage

# Tests de seguridad específicos
./vendor/bin/pest tests/Security

# Static analysis
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=5
```

## 📚 Documentación

| Archivo | Descripción |
|---------|-------------|
| [DEPLOY.md](DEPLOY.md) | Guía completa despliegue cPanel |
| [SECURITY.md](SECURITY.md) | Detalle hardening, CSP, headers, rate limiting |
| [INCIDENT_RESPONSE.md](INCIDENT_RESPONSE.md) | Runbook respuesta a incidentes |
| [CHANGELOG.md](CHANGELOG.md) | Historial de cambios |

## 🤝 Contribución

1. Fork del repositorio
2. Rama feature: `git checkout -b feat/nueva-funcionalidad`
3. Commits convencionales: `feat:`, `fix:`, `security:`, `docs:`
4. Tests obligatorios para nueva funcionalidad
5. PR con descripción completa y checklist seguridad

## 📄 Licencia

Proyecto propietario - SAT Ica. Todos los derechos reservados.

## 🆘 Contacto Seguridad

**Reportes de vulnerabilidades**: seguridad@satica.gob.pe  
**PGP Key**: Disponible en https://satica.gob.pe/.well-known/security.txt

---

> **Nota**: Este proyecto prioriza la seguridad sobre la velocidad de desarrollo. Cualquier cambio que afecte la postura de seguridad requiere revisión y aprobación del equipo de seguridad antes de merge.