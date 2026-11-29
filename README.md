# SAT Ica - Sitio Web Institucional

> **Superintendencia de Administración Tributaria de Ica**  
> Sitio web institucional con hardening de seguridad tras incidente de hackeo previo.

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

## 🚀 Instalación Local

### Requisitos
- PHP 8.3+
- Composer 2.6+
- Node.js 20+ & npm
- MySQL 8.0+ / MariaDB 10.6+
- Redis (opcional, para colas/cache)

### Pasos

```bash
# 1. Clonar repositorio
git clone https://github.com/JoseMC22/sat-ica-web.git
cd sat-ica-web

# 2. Instalar dependencias PHP
composer install

# 3. Instalar dependencias JS
npm install

# 4. Configurar entorno
cp .env.example .env
php artisan key:generate

# 5. Configurar .env (ver sección Configuración)

# 6. Migraciones y seeders
php artisan migrate --seed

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
APP_URL=https://sat-ica.gob.pe
APP_TIMEZONE=America/Lima

# SECURITY - OBLIGATORIO
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=strict
SANCTUM_STATEFUL_DOMAINS=sat-ica.gob.pe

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
MAIL_USERNAME=alertas@sat-ica.gob.pe
MAIL_PASSWORD=*****
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=alertas@sat-ica.gob.pe
MAIL_FROM_NAME="SAT Ica Seguridad"

# BACKUP (spatie/laravel-backup)
BACKUP_DISK=s3                # O sftp, dropbox, etc.
BACKUP_S3_BUCKET=sat-ica-backups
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

**Reportes de vulnerabilidades**: seguridad@sat-ica.gob.pe  
**PGP Key**: Disponible en https://sat-ica.gob.pe/.well-known/security.txt

---

> **Nota**: Este proyecto prioriza la seguridad sobre la velocidad de desarrollo. Cualquier cambio que afecte la postura de seguridad requiere revisión y aprobación del equipo de seguridad antes de merge.