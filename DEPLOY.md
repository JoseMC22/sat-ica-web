# Guía de Despliegue - SAT Ica en cPanel

## 📋 Requisitos del Hosting cPanel

| Requisito | Mínimo | Recomendado |
|-----------|--------|-------------|
| **PHP** | 8.3 | 8.3+ (último patch) |
| **MySQL/MariaDB** | 10.6 / 8.0 | 10.11 / 8.3 |
| **RAM** | 1 GB | 2+ GB |
| **Disco** | 5 GB | 10+ GB SSD |
| **SSL** | Let's Encrypt | Let's Encrypt + HSTS preload |
| **Extensiones PHP** | ver abajo | todas + redis, imagick |

### Extensiones PHP Obligatorias
```
bcmath, ctype, curl, dom, fileinfo, filter, gd, hash, iconv, intl, json,
mbstring, mysqlnd, openssl, pcre, pdo, pdo_mysql, phar, posix, readline,
session, simplexml, tokenizer, xml, xmlreader, xmlwriter, zip, zlib,
redis, imagick, exif, opcache
```

## 🔧 Configuración Previa en cPanel

### 1. Crear Base de Datos
```
cPanel > Bases de datos MySQL®
- Nombre BD: sat_ica
- Usuario: sat_ica_user
- Contraseña: [GENERAR 32 CHARS ALEATORIOS]
- Privilegios: ALL PRIVILEGES
```

### 2. Configurar PHP (Selector de Versión)
```
cPanel > Seleccionar versión de PHP
- Versión: 8.3 (o superior)
- Extensiones: Habilitar TODAS las obligatorias
- Opciones php.ini:
  memory_limit = 256M
  max_execution_time = 120
  post_max_size = 50M
  upload_max_filesize = 50M
  max_input_vars = 3000
  opcache.enable = 1
  opcache.memory_consumption = 128
  opcache.interned_strings_buffer = 16
  opcache.max_accelerated_files = 10000
  expose_php = Off
  display_errors = Off
  log_errors = On
  error_log = /home/tu_usuario/php_error.log
  disable_functions = exec,shell_exec,system,passthru,proc_open,popen,curl_exec,curl_multi_exec,parse_ini_file,show_source
```

### 3. Configurar Node.js (Selector de Aplicaciones)
```
cPanel > Configurar aplicación Node.js
- Crear aplicación:
  - Versión Node.js: 20.x LTS
  - Modo: Production
  - Raíz: /home/tu_usuario/satica-web
  - Archivo inicio: public/index.php (NO usar Node.js para Laravel)
  - **NOTA**: Laravel NO usa Node.js en producción. El selector Node.js es para apps Node puro.
  - Para Laravel: usar "Configurar aplicación PHP" o despliegue manual
```

### 4. SSL / TLS
```
cPanel > SSL/TLS > Administrar sitios SSL
- Instalar certificado Let's Encrypt (AutoSSL)
- Forzar HTTPS: ON
- HSTS: ON (max-age=31536000; includeSubDomains; preload)
```

## 📁 Estructura de Despliegue

```
/home/tu_usuario/
├── satica-web/              # Código fuente (FUERA de public_html)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── public/               # Document root APUNTA AQUÍ
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   ├── tests/
│   ├── .env                  # NUNCA en public_html
│   ├── artisan
│   └── composer.json
├── public_html/              # Document root público
│   └── .htaccess             # Redirige a satica-web/public
└── backups/                  # Backups automáticos (fuera de web)
```

## 🚀 Pasos de Despliegue

### Opción A: Despliegue Manual (Recomendado para control total)

```bash
# 1. En tu máquina local - Preparar release
cd satica-web
git checkout main
git pull origin main

# Instalar dependencias producción
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
npm ci --production
npm run build

# Limpiar caches
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# Crear archivo de versión
echo $(git rev-parse HEAD) > public/version.txt
echo $(date -u +"%Y-%m-%d %H:%M:%S UTC") >> public/version.txt

# 2. Subir archivos (SFTP/SCP/rsync)
# EXCLUIR: .git, .env, .env.*, node_modules, storage/logs, storage/framework/cache, storage/framework/sessions, storage/framework/views, tests, .github
rsync -avz --exclude='.git' --exclude='.env*' --exclude='node_modules' --exclude='storage/logs/*' --exclude='storage/framework/cache/*' --exclude='storage/framework/sessions/*' --exclude='storage/framework/views/*' --exclude='tests' --exclude='.github' ./ usuario@servidor:/home/tu_usuario/satica-web/

# 3. En servidor (SSH) - Configurar
ssh usuario@servidor
cd /home/tu_usuario/satica-web

# Configurar .env producción (ver README.md)
cp .env.example .env
# EDITAR .env con valores producción

# Generar key si no existe
php artisan key:generate --force

# Permisos
chmod -R 755 .
chmod -R 775 storage bootstrap/cache
chown -R usuario:usuario .
# Si PHP corre como usuario diferente:
# chown -R www-data:www-data storage bootstrap/cache

# Storage link
php artisan storage:link

# Migraciones
php artisan migrate --force

# Base de datos MySQL completa (índices, vistas, SPs, roles, admin):
# ver database/mysql/README.md — o todo junto:
#   chmod +x scripts/deploy/mysql/bootstrap.sh
#   ADMIN_EMAIL=... ADMIN_PASSWORD='minimo12caracteres' \
#     ./scripts/deploy/mysql/bootstrap.sh

# Sin SSH (phpMyAdmin > Importar, un archivo por vez, en este orden):
#   database/mysql/00_create_database.sql   solo si la base no existe
#   database/mysql/01_schema.sql
#   database/mysql/02_indexes.sql           opcional
#   database/mysql/03_views.sql             opcional
#   database/mysql/04_procedures.sql        opcional
#   database/mysql/05_seed.sql              roles, zona home-hero, admin
# Tras el import, `php artisan migrate --force` debe decir "Nothing to migrate"
# y hay que cambiar la contraseña del admin de arranque (admin@example.com).

# Optimizar
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan filament:optimize  # Si usas Filament

# Limpiar opcache
php -r "opcache_reset();"
```

### Opción B: Git Deploy (cPanel Git Version Control)

```
cPanel > Git Version Control
- Crear repositorio:
  - Ruta clon: /home/tu_usuario/satica-web
  - URL: https://github.com/JoseMC22/satica-web.git
  - Rama: main
- Configurar deploy:
  - Script deploy: .cpanel/deploy.sh (ver abajo)
```

**Archivo `.cpanel/deploy.sh`**:
```bash
#!/bin/bash
set -e

cd /home/tu_usuario/satica-web

# Pull latest
git pull origin main

# Dependencias
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
npm ci --production
npm run build

# Laravel
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan filament:optimize

# Permisos
chmod -R 775 storage bootstrap/cache

# Opcional: reiniciar queue workers
# pkill -f "queue:work" && php artisan queue:restart

echo "Deploy completado: $(date)"
```

### Opción C: GitHub Actions → cPanel (SFTP/SSH)

Ver `.github/workflows/deploy.yml` en el repositorio.

## 🔗 Configurar Document Root

### Opción 1: cPanel > Dominios > Document Root
- Dominio principal: `/home/tu_usuario/satica-web/public`
- Subdominios: crear alias o addon domain apuntando igual

### Opción 2: Symlink (si no puedes cambiar document root)
```bash
# En servidor
cd /home/tu_usuario
rm -rf public_html
ln -s satica-web/public public_html
```

### Opción 3: .htaccess en public_html (redirección)
```apache
# /home/tu_usuario/public_html/.htaccess
RewriteEngine On
RewriteCond %{REQUEST_URI} !^/satica-web/public/
RewriteRule ^(.*)$ /satica-web/public/$1 [L,QSA]
```

## ⚙️ Configuración .htaccess Producción

**Archivo: `/home/tu_usuario/satica-web/public/.htaccess`**

```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Forzar HTTPS
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    # Headers de Seguridad
    <IfModule mod_headers.c>
        # HSTS (1 año, includeSubDomains, preload)
        Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload" env=HTTPS

        # CSP - Configurado via middleware Laravel (nonces dinámicos)
        # Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'nonce-%{CSP_NONCE}e'; style-src 'self' 'nonce-%{CSP_NONCE}e'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';"

        # Otros headers
        Header always set X-Frame-Options "DENY"
        Header always set X-Content-Type-Options "nosniff"
        Header always set Referrer-Policy "strict-origin-when-cross-origin"
        Header always set Permissions-Policy "accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()"
        Header always set Cross-Origin-Opener-Policy "same-origin"
        Header always set Cross-Origin-Resource-Policy "same-origin"
        Header always set Cross-Origin-Embedder-Policy "require-corp"

        # Eliminar headers servidor
        Header unset Server
        Header unset X-Powered-By
    </IfModule>

    # Proteger archivos sensibles
    <FilesMatch "^\.env|composer\.json|composer\.lock|package\.json|package-lock\.json|yarn\.lock|\.gitignore|\.gitattributes|README\.md|CHANGELOG\.md|LICENSE|phpunit\.xml|phpstan\.neon|pint\.json|DEPLOY\.md|SECURITY\.md|INCIDENT_RESPONSE\.md">
        Require all denied
    </FilesMatch>

    # Proteger directorios
    RedirectMatch 403 /\.(git|env|github|vscode|idea)($|/)

    # Cache estáticos (1 año)
    <FilesMatch "\.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot|webp|avif)$">
        Header set Cache-Control "max-age=31536000, public, immutable"
    </FilesMatch>

    # No cache para HTML
    <FilesMatch "\.html$">
        Header set Cache-Control "no-store, no-cache, must-revalidate, max-age=0"
    </FilesMatch>

    # Compresión
    <IfModule mod_deflate.c>
        AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript application/json application/xml application/rss+xml image/svg+xml
    </IfModule>

    # Laravel front controller
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^ index.php [L]
</IfModule>

# PHP Settings (si no se pueden configurar en php.ini)
<IfModule mod_php.c>
    php_value expose_php Off
    php_value display_errors Off
    php_value log_errors On
    php_value error_log /home/tu_usuario/php_error.log
</IfModule>
```

## ⏰ Tareas Programadas (Cron Jobs)

```
cPanel > Cron Jobs
# Laravel Scheduler (cada minuto)
* * * * * /usr/local/bin/php /home/tu_usuario/satica-web/artisan schedule:run >> /dev/null 2>&1

# Limpieza logs (diario 3 AM)
0 3 * * * find /home/tu_usuario/satica-web/storage/logs -name "*.log" -mtime +30 -delete

# Backup BD (diario 2 AM)
0 2 * * * /usr/local/bin/php /home/tu_usuario/satica-web/artisan backup:run --only-db >> /home/tu_usuario/backups/backup-db.log 2>&1

# Backup completo (semanal domingo 1 AM)
0 1 * * 0 /usr/local/bin/php /home/tu_usuario/satica-web/artisan backup:run >> /home/tu_usuario/backups/backup-full.log 2>&1

# Optimización BD (mensual)
0 4 1 * * /usr/local/bin/php /home/tu_usuario/satica-web/artisan db:optimize >> /home/tu_usuario/backups/optimize.log 2>&1
```

## 🔄 Queue Workers (Supervisor)

```
cPanel > Terminal (requiere acceso SSH root/sudo) O configurar en .bashrc

# Si tienes acceso root:
# /etc/supervisor/conf.d/laravel-worker.conf
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=/usr/local/bin/php /home/tu_usuario/satica-web/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --memory=128
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=tu_usuario
numprocs=2
redirect_stderr=true
stdout_logfile=/home/tu_usuario/satica-web/storage/logs/worker.log
stopwaitsecs=3600

# Luego: supervisorctl reread && supervisorctl update && supervisorctl start laravel-worker:*
```

**Sin acceso root (cPanel compartido):**
- Usar `cPanel > Procesos en segundo plano` si disponible
- O cron cada 5 min: `*/5 * * * * /usr/local/bin/php /home/tu_usuario/satica-web/artisan queue:work --once --max-time=240 >> /dev/null 2>&1`

## ✅ Checklist Post-Deploy

- [ ] Sitio carga en HTTPS con certificado válido
- [ ] Headers seguridad presentes (ver con `curl -I https://satica.gob.pe`)
- [ ] CSP no bloquea recursos legítimos (consola navegador)
- [ ] Panel admin accesible: `/admin` (Filament) o `/login` (Breeze)
- [ ] 2FA funciona: login admin → QR code → TOTP
- [ ] Formularios públicos: CSRF token presente, validación server-side
- [ ] Subida imágenes: WebP, tamaño límite, sanitización nombre archivo
- [ ] Logs: `storage/logs/laravel.log` escribiendo, rotación configurada
- [ ] Backups: ejecutar manual `php artisan backup:run` y verificar en S3/SFTP
- [ ] Queue worker: procesando jobs (ver `php artisan queue:monitor`)
- [ ] Scheduler: `php artisan schedule:list` muestra tareas
- [ ] Rate limiting: probar login fallido 5 veces → bloqueo 1 min
- [ ] Auditoría: crear/editar/borrar en admin → verificar tabla `audits`
- [ ] Monitoreo: uptime check, SSL expiry alert, backup success alert

## 🔁 Rollback Rápido

```bash
# En servidor
cd /home/tu_usuario/satica-web

# Último commit estable conocido
git log --oneline -10
git checkout <commit-hash-estable>

# Rebuild
composer install --no-dev --optimize-autoloader
npm ci --production && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan filament:optimize
```

## 📞 Contactos de Emergencia

| Rol | Contacto |
|-----|----------|
| DevOps / Servidor | hosting@satica.gob.pe |
| Seguridad | seguridad@satica.gob.pe |
| Desarrollo | dev@satica.gob.pe |
| Proveedor cPanel | Soporte proveedor hosting |

---

**Última actualización**: $(date -u +"%Y-%m-%d")
**Versión**: 1.0