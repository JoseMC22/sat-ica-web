# Runbook de Respuesta a Incidentes - SAT Ica

> **Objetivo**: Detectar, contener, erradicar y recuperarse de incidentes de seguridad en < 4 horas (MTTR objetivo).

---

## 📞 Contactos de Emergencia

| Rol | Nombre | Teléfono | Email | Disponibilidad |
|-----|--------|----------|-------|----------------|
| **CISO / Responsable Seguridad** | [Nombre] | +51 XXX XXX XXX | ciso@sat-ica.gob.pe | 24/7 |
| **DevOps / Infraestructura** | [Nombre] | +51 XXX XXX XXX | devops@sat-ica.gob.pe | 24/7 |
| **Desarrollo Lead** | [Nombre] | +51 XXX XXX XXX | devlead@sat-ica.gob.pe | Horario laboral + guardia |
| **Proveedor Hosting** | Soporte cPanel | [Tel proveedor] | soporte@proveedor.com | 24/7 |
| **Autoridades (SIEM/CERT)** | CERT Perú | +51 1 XXX XXXX | cert@cert.gob.pe | 24/7 |

---

## 🚨 Clasificación de Severidad

| Nivel | Definición | Ejemplos | SLA Respuesta | Escalamiento |
|-------|------------|----------|---------------|--------------|
| **P1 - Crítico** | Brecha activa, datos exfiltrados, servicio caído, ransomware | SQLi exitoso, RCE, credenciales admin comprometidas, defacement | **15 min** | Inmediato a CISO + Autoridades |
| **P2 - Alto** | Vulnerabilidad explotable, acceso no autorizado limitado | XSS almacenado, bypass auth, escalación privilegios | **1 hora** | CISO en 30 min |
| **P3 - Medio** | Intento fallido, anomalía, configuración insegura | Rate limit hits, CSP violations, login fallidos masivos | **4 horas** | DevOps en 2 horas |
| **P4 - Bajo** | Hallazgo en auditoría, mejora seguridad | Header faltante, versión expuesta, log incompleto | **Sprint próximo** | Backlog |

---

## 🔄 Flujo de Respuesta (NIST 800-61)

```mermaid
graph TD
    A[Detección] --> B{Clasificación}
    B -->|P1/P2| C[Activar Equipo Respuesta]
    B -->|P3/P4| D[Registrar + Programar]
    C --> E[Contención Inmediata]
    E --> F[Evidencia Forense]
    F --> G[Erradicación]
    G --> H[Recuperación]
    H --> I[Validación]
    I --> J[Post-Mortem]
    J --> K[Mejora Continua]
```

---

## 🎯 FASE 1: DETECCIÓN Y CLASIFICACIÓN (0-15 min)

### Fuentes de Alerta
- **Automatizadas**: CSP reports, Rate limit alerts, Audit log anomalies, Uptime monitoring, SSL expiry
- **Manuales**: Reporte usuario, reporte externo (CERT, investigador), hallazgo interno

### Triage Inicial (Checklist)
```
[ ] 1. Confirmar alerta real (no falso positivo)
[ ] 2. Clasificar severidad (P1-P4)
[ ] 3. Identificar sistemas afectados
[ ] 4. Determinar vector de ataque inicial
[ ] 5. Notificar a responsable según severidad
[ ] 6. Iniciar cronología incidente (ticket/incident log)
```

### Plantilla Ticket Incidente
```markdown
# INC-YYYYMMDD-XXX - [Título descriptivo]

**Severidad**: P1/P2/P3/P4
**Detectado**: YYYY-MM-DD HH:MM UTC
**Fuente**: [Automatizada/Manual - Detalle]
**Sistemas**: [web, admin, db, storage, email, etc.]
**Vector Inicial**: [SQLi, XSS, Credenciales, Desconocido]
**Impacto Estimado**: [Datos, Disponibilidad, Integridad, Confidencialidad]
**Equipo Asignado**: [Nombres + roles]
**Estado**: 🔴 Activo / 🟡 Contenido / 🟢 Resuelto / ⚪ Cerrado
```

---

## 🛡️ FASE 2: CONTENCIÓN INMEDIATA (15-60 min)

### Acciones por Tipo de Incidente

#### A. Compromiso Credenciales Admin / 2FA Bypass
```bash
# 1. Revocar sesiones inmediatamente
php artisan auth:logout-all-users

# 2. Rotar APP_KEY (invalida todas las sesiones/cookies)
php artisan key:generate --force

# 3. Deshabilitar usuarios comprometidos
php artisan user:disable --email=comprometido@sat-ica.gob.pe

# 4. Forzar reset 2FA para todos admins
php artisan 2fa:reset-all --role=admin

# 5. Bloquear IPs atacantes (WAF / .htaccess / iptables)
# Cloudflare: Firewall Rules > Block IP
# .htaccess: Deny from 192.0.2.0/24
```

#### B. Inyección SQL / RCE / File Upload Malicioso
```bash
# 1. Poner sitio en mantenimiento (solo IPs autorizadas)
php artisan down --secret="token-seguro-aleatorio" --render="errors.503"

# 2. Bloquear tráfico sospechoso en WAF/Cloudflare
# Rule: Block requests with SQL keywords in params (union, select, drop, etc.)

# 3. Identificar archivos subidos maliciosos
find storage/app/public -type f -name "*.php" -o -name "*.phtml" -o -name "*.php5" -o -name "*.php7"
find storage/app/public -type f -exec file {} \; | grep -v "image\|text\|pdf"

# 4. Cuarentena archivos sospechosos
mkdir -p storage/quarantine/$(date +%Y%m%d)
mv storage/app/public/sospechoso.php storage/quarantine/$(date +%Y%m%d)/
```

#### C. Defacement / Modificación Contenido
```bash
# 1. Identificar cambios no autorizados (audit trail)
php artisan audit:show --model=Article --since="2 hours ago"
php artisan audit:show --model=Page --since="2 hours ago"

# 2. Restaurar desde backup conocido bueno
# Ver FASE 4: Recuperación

# 3. Verificar integridad código fuente
git status
git diff HEAD~10..HEAD --name-only
```

#### D. Fuga de Datos / Exfiltración
```bash
# 1. Revisar logs de acceso anómalos
grep -E "(SELECT.*FROM|UNION|INTO OUTFILE|LOAD_FILE)" storage/logs/laravel.log
awk '$10 > 10000000' storage/logs/access.log  # Requests > 10MB response

# 2. Verificar auditoría de exports/downloads masivos
php artisan audit:show --event=download --since="24 hours ago"

# 3. Notificar a autoridades si datos personales (Ley 29733 Perú)
# CERT Perú + Autoridad Protección Datos Personales
```

### Contención de Red (cPanel/Hosting)
```bash
# Opción 1: Modo mantenimiento cPanel (si no se puede por artisan)
# cPanel > Archivos > Administrador > public_html > .htaccess
# Agregar al inicio:
RewriteEngine On
RewriteCond %{REMOTE_ADDR} !^TU_IP_ADMIN$
RewriteRule ^(.*)$ /maintenance.html [R=503,L]

# Opción 2: Bloquear por IP en Cloudflare (recomendado)
# Dashboard > Security > WAF > Custom Rules > Block IP/ASN/Country

# Opción 3: Rate limiting extremo emergencia
# Cloudflare > Security > Settings > Security Level: "Under Attack Mode"
```

---

## 🔍 FASE 3: ANÁLISIS FORENSE Y EVIDENCIA (Paralelo a contención)

### Preservación de Evidencia (Orden de Volatilidad)
1. **Memoria/Procesos** → `ps aux`, `netstat -tulpn`, `lsof -i` (si acceso SSH root)
2. **Logs activos** → `storage/logs/laravel.log`, `storage/logs/security.log`, `storage/logs/audit.log`
3. **Base de datos** → Dump tablas `audits`, `sessions`, `personal_access_tokens`, `password_reset_tokens`
4. **Sistema de archivos** → `storage/app/`, `public/`, `.env` (hash, no contenido)
5. **Configuración** → `config/`, `.htaccess`, `php.ini`, crontabs

### Comandos de Recolección (Ejecutar en orden)
```bash
# 1. Crear directorio evidencia con timestamp
EVIDENCE_DIR="/home/tu_usuario/evidence/INC-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$EVIDENCE_DIR"/{logs,db,fs,config,network}

# 2. Logs aplicación (últimas 24h)
cp storage/logs/*.log "$EVIDENCE_DIR/logs/"
journalctl -u php-fpm --since "24 hours ago" > "$EVIDENCE_DIR/logs/php-fpm.log" 2>/dev/null || true

# 3. Base de datos - Tablas críticas
mysqldump -u sat_ica_app -p sat_ica audits sessions personal_access_tokens password_reset_tokens users > "$EVIDENCE_DIR/db/critical_tables.sql"

# 4. Auditoría completa (últimas 72h)
php artisan audit:export --since="72 hours ago" --format=json > "$EVIDENCE_DIR/db/audit_export.json"

# 5. Sistema de archivos - Hashes
find storage/app public -type f -exec sha256sum {} \; > "$EVIDENCE_DIR/fs/file_hashes.txt"
tar -czf "$EVIDENCE_DIR/fs/storage_public.tar.gz" storage/app public 2>/dev/null || true

# 6. Configuración (SIN secretos)
cp -r config "$EVIDENCE_DIR/config/"
cp .htaccess "$EVIDENCE_DIR/config/" 2>/dev/null || true
cp public/.htaccess "$EVIDENCE_DIR/config/public_htaccess" 2>/dev/null || true
# .env: solo hashes de valores
grep -v '^#' .env | cut -d'=' -f1 | while read key; do echo "$key=$(grep "^$key=" .env | cut -d'=' -f2- | sha256sum | cut -d' ' -f1)"; done > "$EVIDENCE_DIR/config/env_hashes.txt"

# 7. Red y procesos (si acceso)
netstat -tulpn > "$EVIDENCE_DIR/network/netstat.txt" 2>/dev/null || true
ss -tulpn > "$EVIDENCE_DIR/network/ss.txt" 2>/dev/null || true
ps auxf > "$EVIDENCE_DIR/network/ps.txt" 2>/dev/null || true
crontab -l > "$EVIDENCE_DIR/network/crontab.txt" 2>/dev/null || true

# 8. Integridad código
cd /home/tu_usuario/sat-ica-web
git log --oneline -20 > "$EVIDENCE_DIR/config/git_log.txt"
git status > "$EVIDENCE_DIR/config/git_status.txt"
git diff HEAD~5..HEAD > "$EVIDENCE_DIR/config/git_diff.patch"

# 9. Empaquetar y cifrar
tar -czf "$EVIDENCE_DIR.tar.gz" -C "$(dirname "$EVIDENCE_DIR")" "$(basename "$EVIDENCE_DIR")"
gpg --symmetric --cipher-algo AES256 "$EVIDENCE_DIR.tar.gz"
# Guardar passphrase en gestor contraseñas seguro
```

### Análisis Inicial (Preguntas Clave)
- ¿Cuál fue el vector inicial? (Revisar logs WAF, access.log, audit trail)
- ¿Qué datos se accedieron/modificaron? (Auditoría + DB diff)
- ¿Hay persistencia? (Backdoors, cron jobs, SSH keys, scheduled tasks)
- ¿Cuentas comprometidas? (Last login, 2FA status, session tokens)
- ¿Indicadores de compromiso (IoCs)? (IPs, hashes, dominios, user-agents)

---

## 🧹 FASE 4: ERRADICACIÓN

### Pasos Obligatorios
```
[ ] 1. Identificar y eliminar TODOS los vectores de persistencia
[ ] 2. Rotar TODAS las credenciales (DB, Redis, Mail, S3, API keys, JWT, APP_KEY)
[ ] 3. Revisar y limpiar código: git diff, buscar backdoors, eval, base64_decode, shell_exec
[ ] 4. Aplicar parches/actualizaciones (composer update, npm audit fix, PHP patch)
[ ] 5. Reforzar configuración (WAF rules, rate limits, CSP, headers)
[ ] 6. Verificar integridad backups (test restore en entorno aislado)
[ ] 7. Escanear malware (ClamAV, maldet, rkhunter si acceso root)
```

### Rotación Completa de Secretos
```bash
# 1. APP_KEY
php artisan key:generate --force

# 2. Database
# Cambiar en panel hosting > MySQL > Change Password
# Actualizar .env

# 3. Redis
# Cambiar en panel hosting > Redis > Change Password
# Actualizar .env

# 4. Mail / SMTP
# Cambiar en proveedor email
# Actualizar .env

# 5. S3 / Backup Storage
# AWS IAM > Rotar access keys
# Actualizar .env

# 6. JWT (si se usa)
php artisan jwt:secret --force

# 7. API Keys terceros (Cloudflare, reCAPTCHA, etc.)
# Rotar en cada proveedor

# 8. Limpiar cache y sesiones
php artisan cache:clear
php artisan session:flush
php artisan view:clear
php artisan config:clear
php artisan route:clear
redis-cli FLUSHALL  # Si acceso Redis
```

### Limpieza Código (Buscar Backdoors)
```bash
# Patrones sospechosos en código PHP
grep -r "eval\|exec\|shell_exec\|system\|passthru\|popen\|proc_open\|base64_decode\|gzinflate\|str_rot13\|create_function\|assert\|preg_replace.*\/e" --include="*.php" app/ config/ routes/ database/ resources/views/ public/

# Archivos modificados recientemente
find . -name "*.php" -mtime -7 -not -path "./vendor/*" -not -path "./node_modules/*" -not -path "./.git/*"

# Comparar con git
git diff HEAD~10..HEAD -- "*.php" | grep -E "^\+.*(eval|exec|shell|base64|gzinflate)"
```

---

## ♻️ FASE 5: RECUPERACIÓN

### Estrategia de Restauración

#### Opción A: Restore desde Backup Limpio (Recomendado P1/P2)
```bash
# 1. Verificar backup más reciente ANTES del incidente
php artisan backup:list --disk=s3

# 2. Restaurar BD en entorno de staging PRIMERO
# Crear BD temporal
mysql -u sat_ica_app -p sat_ica_staging < backup_20241128_020000.sql

# 3. Validar integridad datos
php artisan migrate:status --database=staging
php artisan audit:verify --database=staging

# 4. Si staging OK → Restaurar producción
# MODO MANTENIMIENTO
php artisan down --secret="recovery-token" --render="errors.503"

# Restaurar BD
mysql -u sat_ica_app -p sat_ica < backup_20241128_020000.sql

# Restaurar archivos (storage/app/public)
# Desde S3 o backup local
aws s3 sync s3://sat-ica-backups/storage/ storage/app/public/ --delete

# 5. Rebuild y verificar
composer install --no-dev --optimize-autoloader
npm ci --production && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan filament:optimize

# 6. Levantar sitio
php artisan up
```

#### Opción B: Limpieza Selectiva (Solo P3/P4 o si backup no confiable)
```bash
# 1. Revertir cambios maliciosos en BD (usando auditoría)
php artisan audit:rollback --model=Article --since="2024-11-28 10:00:00"
php artisan audit:rollback --model=User --since="2024-11-28 10:00:00"

# 2. Eliminar cuentas creadas por atacante
php artisan user:delete --created-after="2024-11-28 10:00:00" --exclude-admins

# 3. Limpiar archivos subidos maliciosos
php artisan media:clean --since="2024-11-28 10:00:00"

# 4. Rebuild assets y cache
npm run build
php artisan optimize:clear && php artisan optimize
```

### Validación Post-Recuperación (Checklist)
```
[ ] Sitio carga correctamente (HTTP 200, HTTPS, headers seguridad)
[ ] Panel admin accesible, 2FA funciona
[ ] Login/Registro usuarios funciona
[ ] CRUD artículos/noticias/publicidad/organigrama funciona
[ ] Subida imágenes: WebP, sanitización, límites
[ ] Auditoría registrando nuevas acciones
[ ] Rate limiting activo (probar 6 requests seguidos → 429)
[ ] CSP sin violaciones en consola navegador
[ ] Backups programados ejecutándose
[ ] Queue workers procesando
[ ] Scheduler ejecutando tareas
[ ] Logs escribiendo en security.log, audit.log, laravel.log
[ ] Monitoreo uptime/SSL green
[ ] Test penetración básico (OWASP ZAP o manual)
```

---

## 📋 FASE 6: POST-MORTEM (Dentro de 48 horas)

### Plantilla Post-Mortem
```markdown
# Post-Mortem: INC-YYYYMMDD-XXX

## Resumen Ejecutivo
- **Fecha**: YYYY-MM-DD
- **Duración**: X horas Y minutos
- **Severidad**: P1/P2/P3
- **Impacto**: [Datos afectados, usuarios, disponibilidad]
- **Causa Raíz**: [Descripción técnica concisa]

## Cronología
| Hora (UTC) | Evento | Acción | Responsable |
|------------|--------|--------|-------------|
| HH:MM | Detección alerta | ... | ... |
| HH:MM | Clasificación P1 | ... | ... |
| HH:MM | Contención iniciada | ... | ... |
| HH:MM | Erradicación completada | ... | ... |
| HH:MM | Recuperación verificada | ... | ... |

## Análisis Causa Raíz (5 Whys)
1. ¿Qué pasó? → [Respuesta]
2. ¿Por qué pasó? → [Respuesta]
3. ¿Por qué no se detectó antes? → [Respuesta]
4. ¿Por qué las defensas fallaron? → [Respuesta]
5. ¿Por qué el impacto fue X? → [Respuesta]

**Causa Raíz Final**: [Una frase]

## Qué Funcionó Bien
- [Ej: WAF bloqueó 90% intentos, alertas CSP detectaron XSS, backups funcionaron]

## Qué Falló
- [Ej: Rate limit muy laxo, 2FA no obligatorio para editor, logs no centralizados]

## Acciones Correctivas (Action Items)
| ID | Acción | Responsable | Fecha Límite | Estado |
|----|--------|-------------|--------------|--------|
| AC-001 | Implementar rate limit adaptativo por usuario | DevOps | YYYY-MM-DD | 🟡 En progreso |
| AC-002 | 2FA obligatorio para TODOS los roles con acceso admin | Dev Lead | YYYY-MM-DD | 🔴 Pendiente |
| AC-003 | Centralizar logs en SIEM (Elastic/Splunk) | DevOps | YYYY-MM-DD | 🔴 Pendiente |
| AC-004 | Simulacro trimestral respuesta incidentes | CISO | YYYY-MM-DD | 🔴 Pendiente |

## Lecciones Aprendidas
- [Lección 1]
- [Lección 2]

## Métricas
- **MTTD** (Mean Time to Detect): X minutos
- **MTTA** (Mean Time to Acknowledge): X minutos
- **MTTC** (Mean Time to Contain): X minutos
- **MTTR** (Mean Time to Recover): X horas
- **Datos perdidos**: X registros / 0
- **Usuarios afectados**: X
```

---

## 📦 Kit de Herramientas de Emergencia

### Scripts Pre-aprovados (Guardar en `/home/tu_usuario/emergency/`)

**`emergency_lockdown.sh`** - Bloqueo total inmediato
```bash
#!/bin/bash
# USO: ./emergency_lockdown.sh "Razón del bloqueo"
REASON="${1:-Incidente de seguridad}"
cd /home/tu_usuario/sat-ica-web
php artisan down --secret="$(openssl rand -hex 16)" --render="errors.503" --retry=3600
echo "Sitio en mantenimiento. Razón: $REASON"
# Notificar Slack/Email
curl -X POST -H 'Content-type: application/json' --data "{\"text\":\"🚨 LOCKDOWN: $REASON\"}" $SLACK_WEBHOOK_URL
```

**`emergency_rotate_secrets.sh`** - Rotación masiva
```bash
#!/bin/bash
cd /home/tu_usuario/sat-ica-web
php artisan key:generate --force
php artisan jwt:secret --force 2>/dev/null || true
php artisan cache:clear
php artisan session:flush
redis-cli FLUSHALL 2>/dev/null || true
echo "Secretos rotados. Actualizar .env con nuevos valores de DB, Redis, Mail, S3."
```

**`emergency_backup_verify.sh`** - Verificar backup
```bash
#!/bin/bash
LATEST=$(aws s3 ls s3://sat-ica-backups/ --recursive | sort | tail -1 | awk '{print $4}')
echo "Último backup: $LATEST"
aws s3 cp s3://sat-ica-backups/$LATEST /tmp/latest_backup.tar.gz
tar -tzf /tmp/latest_backup.tar.gz | head -20
echo "Verificar integridad manualmente antes de restaurar."
```

---

## 📚 Referencias Normativas (Perú)

- **Ley 29733** - Ley de Protección de Datos Personales
- **DS 003-2013-JUS** - Reglamento Ley 29733
- **RM 154-2022-JUS** - Guía Notificación Brechas Seguridad
- **Directiva 003-2021-JUS/DSG** - Gestión Incidentes Seguridad
- **CERT Perú** - https://www.cert.gob.pe/ (Reportar incidentes)

---

## 🔄 Simulacros y Entrenamiento

| Frecuencia | Actividad | Participantes |
|------------|-----------|---------------|
| **Mensual** | Tabletop exercise (30 min) | DevOps + Dev Lead + CISO |
| **Trimestral** | Simulacro técnico completo (2-4 hrs) | Todo equipo técnico |
| **Anual** | Simulacro con autoridad (CERT) | Equipo + CISO + Legal |

**Escenarios de práctica**:
1. Credenciales admin filtradas en GitHub público
2. SQLi en formulario público → exfiltración BD
3. Ransomware en servidor compartido hosting
4. Supply chain attack (paquete composer malicioso)
5. Insider threat (empleado borra BD)

---

**Versión**: 1.0
**Última actualización**: $(date -u +"%Y-%m-%d")
**Próxima revisión**: +90 días
**Aprobado por**: CISO SAT Ica
**Clasificación**: CONFIDENCIAL - Solo equipo autorizado