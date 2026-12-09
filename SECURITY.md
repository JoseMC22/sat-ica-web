# Guía de Hardening de Seguridad - SAT Ica

> **Principio**: *Defense in Depth* - Múltiples capas de seguridad, cada una mitigando fallos de las anteriores.

---

## 1. Content Security Policy (CSP) - Nivel 3 con Nonces

### Implementación en Laravel

**Middleware: `app/Http/Middleware/ContentSecurityPolicy.php`**
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        $response = $next($request);

        $csp = $this->buildCSP($nonce, $request);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('Content-Security-Policy-Report-Only', $csp . '; report-uri /csp-report');

        return $response;
    }

    private function buildCSP(string $nonce, Request $request): string
    {
        $isAdmin = $request->is('admin*') || $request->routeIs('filament*');

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic'",
            "style-src 'self' 'nonce-{$nonce}'",
            "img-src 'self' data: https:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
            "media-src 'self'",
            "manifest-src 'self'",
            "worker-src 'self' blob:",
            "frame-src 'none'",
        ];

        if ($isAdmin) {
            // Filament/Alpine necesita unsafe-inline para estilos dinámicos (mitigado con nonce)
            $directives[] = "script-src-elem 'self' 'nonce-{$nonce}' 'strict-dynamic'";
            $directives[] = "style-src-elem 'self' 'nonce-{$nonce}'";
        }

        return implode('; ', $directives);
    }
}
```

**Registrar en `bootstrap/app.php`:**
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [
        \App\Http\Middleware\ContentSecurityPolicy::class,
    ]);
})
```

**Uso en Blade (`resources/views/layouts/app.blade.php`):**
```blade
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csp-nonce" content="{{ request()->attributes->get('csp_nonce') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Scripts inline CON NONCE --}}
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        window.CSP_NONCE = "{{ request()->attributes->get('csp_nonce') }}";
    </script>
</head>
<body>
    {{-- HTMX con nonce --}}
    <script src="https://unpkg.com/htmx.org@2.0.0" integrity="sha384-..." crossorigin="anonymous" nonce="{{ request()->attributes->get('csp_nonce') }}"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer nonce="{{ request()->attributes->get('csp_nonce') }}"></script>

    @yield('content')
</body>
</html>
```

### Configuración `.env`
```env
CSP_NONCE_ENABLED=true
CSP_REPORT_URI=/csp-report
CSP_REPORT_ONLY=false  # true solo para testing inicial
```

### Reporte CSP (Endpoint)
```php
// routes/web.php
Route::post('/csp-report', function (Request $request) {
    \Log::channel('security')->warning('CSP Violation', [
        'report' => $request->all(),
        'ip' => $request->ip(),
        'user_agent' => $request->userAgent(),
        'url' => $request->fullUrl(),
    ]);
    return response('', 204);
})->middleware('throttle:10,1')->name('csp.report');
```

---

## 2. Rate Limiting Agresivo

### Configuración `config/rate-limiter.php`
```php
<?php

return [
    'login' => [
        'limit' => 5,
        'decay' => 60, // 1 minuto
        'message' => 'Demasiados intentos de login. Intente en 1 minuto.',
    ],
    'admin' => [
        'limit' => 30,
        'decay' => 60,
    ],
    'api' => [
        'limit' => 60,
        'decay' => 60,
    ],
    'public' => [
        'limit' => 120,
        'decay' => 60,
    ],
    'password_reset' => [
        'limit' => 3,
        'decay' => 3600, // 1 hora
    ],
    'two_factor' => [
        'limit' => 5,
        'decay' => 300, // 5 minutos
    ],
];
```

### Aplicación en Rutas (`routes/web.php`)
```php
use Illuminate\Support\Facades\RateLimiter;

// Login
Route::middleware(['throttle:login'])->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Admin panel
Route::middleware(['auth', 'verified', 'throttle:admin', 'role:admin'])->prefix('admin')->group(function () {
    // Rutas Filament / Admin
});

// API pública
Route::middleware(['throttle:api'])->prefix('api')->group(function () {
    // API routes
});

// Público general
Route::middleware(['throttle:public'])->group(function () {
    // Rutas públicas
});
```

### Rate Limiting por IP + User (Middleware personalizado)
```php
// app/Http/Middleware/AdvancedRateLimit.php
class AdvancedRateLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->user()?->id ? "user:{$request->user()->id}" : "ip:{$request->ip()}";
        $limiter = app('rate-limiter');

        if ($limiter->tooManyAttempts($key, $maxAttempts = 60, $decayMinutes = 1)) {
            return response()->json([
                'message' => 'Rate limit exceeded',
                'retry_after' => $limiter->availableIn($key),
            ], 429);
        }

        $limiter->hit($key, $decayMinutes = 1);

        return $next($request);
    }
}
```

---

## 3. Validación Estricta (FormRequests)

### Regla Base: `app/Rules/SafeInput.php`
```php
<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use HTMLPurifier;
use HTMLPurifier_Config;

class SafeInput implements ValidationRule
{
    private HTMLPurifier $purifier;

    public function __construct(
        private bool $allowHtml = false,
        private int $maxLength = 65535
    ) {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('Cache.DefinitionImpl', null);

        if (!$this->allowHtml) {
            $config->set('HTML.Allowed', '');
        } else {
            // Solo tags seguros para contenido editorial
            $config->set('HTML.Allowed', 'p,b,i,u,em,strong,a[href|title],ul,ol,li,blockquote,br,h2,h3,h4,img[src|alt|width|height]');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        }

        $config->set('CSS.AllowedProperties', 'font-weight,font-style,text-decoration,text-align,color,background-color');
        $config->set('AutoFormat.RemoveEmpty', true);
        $config->set('AutoFormat.RemoveEmpty.RemoveNbsp', true);

        $this->purifier = new HTMLPurifier($config);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value)) {
            $fail('El campo debe ser texto.');
            return;
        }

        if (mb_strlen($value) > $this->maxLength) {
            $fail("El campo no puede exceder {$this->maxLength} caracteres.");
            return;
        }

        // Detectar patrones de ataque comunes
        $dangerousPatterns = [
            '/<script\b/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/expression\s*\(/i',
            '/vbscript:/i',
            '/data:text\/html/i',
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $value)) {
                \Log::channel('security')->warning('Intento XSS detectado', [
                    'attribute' => $attribute,
                    'pattern' => $pattern,
                    'ip' => request()->ip(),
                    'user_id' => auth()->id(),
                    'value_preview' => mb_substr($value, 0, 200),
                ]);
                $fail('Contenido no permitido detectado.');
                return;
            }
        }

        // Sanitizar si permite HTML
        if ($this->allowHtml) {
            $clean = $this->purifier->purify($value);
            if ($clean !== $value) {
                request()->merge([$attribute => $clean]);
            }
        }
    }
}
```

### Uso en FormRequests
```php
// app/Http/Requests/Admin/StoreArticleRequest.php
class StoreArticleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', new SafeInput()],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:articles,slug'],
            'excerpt' => ['nullable', 'string', 'max:500', new SafeInput()],
            'content' => ['required', 'string', new SafeInput(allowHtml: true, maxLength: 1000000)],
            'category_id' => ['required', 'exists:categories,id'],
            'tags' => ['array', 'max:10'],
            'tags.*' => ['string', 'max:50', new SafeInput()],
            'status' => ['required', 'in:draft,published,archived'],
            'published_at' => ['nullable', 'date', 'after_or_equal:today'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'El contenido es obligatorio.',
            'featured_image.image' => 'El archivo debe ser una imagen válida.',
            'featured_image.max' => 'La imagen no puede superar 5MB.',
        ];
    }
}
```

---

## 4. Autenticación 2FA Obligatoria

### Configuración `config/two-factor-auth.php`
```php
<?php

return [
    'enabled' => env('2FA_ENABLED', true),
    'force_for_roles' => ['admin', 'editor', 'super-admin'],
    'window' => 1, // Ventana de códigos válidos (±1 = 30 seg antes/después)
    'issuer' => 'SAT Ica',
    'digits' => 6,
    'algorithm' => 'sha1',
    'recovery_codes' => 8,
    'confirm_password' => true,
];
```

### Middleware 2FA (`app/Http/Middleware/RequireTwoFactor.php`)
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $forceRoles = config('two-factor-auth.force_for_roles', ['admin']);

        if ($user->hasAnyRole($forceRoles) && !$user->two_factor_enabled) {
            return redirect()->route('two-factor.setup')
                ->with('warning', 'Debe configurar 2FA para acceder al panel de administración.');
        }

        if ($user->hasAnyRole($forceRoles) && !$request->session()->has('2fa_verified')) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
```

---

## 5. RBAC (Control de Acceso Basado en Roles)

### Roles y Permisos (migración `database/migrations/2026_12_09_000000_insert_roles_and_permissions.php`)

La matriz es contrato de la aplicación, no dato de ejemplo: la crea la migración
(`INSERT IGNORE`, idempotente), así que `php artisan migrate` deja una
instalación nueva con los permisos y roles listos. El proyecto no trae seeders.
```php
<?php

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

$permissions = [
    // Artículos/Noticias
    'articles.view', 'articles.create', 'articles.edit', 'articles.delete', 'articles.publish',
    'articles.own.edit', 'articles.own.delete',

    // Categorías/Etiquetas
    'categories.manage', 'tags.manage',

    // Publicidad
    'banners.view', 'banners.create', 'banners.edit', 'banners.delete', 'banners.track',
    'zones.manage',

    // Organigrama
    'orgchart.view', 'orgchart.manage',

    // Usuarios/Sistema
    'users.view', 'users.create', 'users.edit', 'users.delete', 'users.impersonate',
    'roles.manage', 'permissions.manage',
    'audit.view', 'settings.manage', 'backup.manage',
];

foreach ($permissions as $perm) {
    Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
}

$roles = [
    'super-admin' => $permissions,
    'admin' => array_diff($permissions, ['users.impersonate', 'settings.manage', 'backup.manage']),
    'editor' => ['articles.view', 'articles.create', 'articles.edit', 'articles.own.edit', 'articles.own.delete', 'articles.publish', 'categories.manage', 'tags.manage', 'banners.view', 'banners.create', 'banners.edit', 'banners.delete', 'banners.track', 'orgchart.view', 'orgchart.manage'],
    'author' => ['articles.view', 'articles.create', 'articles.own.edit', 'articles.own.delete'],
    'publicidad' => ['banners.view', 'banners.create', 'banners.edit', 'banners.delete', 'banners.track'],
];

foreach ($roles as $roleName => $perms) {
    $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    $role->syncPermissions($perms);
}
```

### Policies (`app/Policies/ArticlePolicy.php`)
```php
<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Article $article): bool { return $article->status === 'published' || $user->can('articles.edit'); }

    public function create(User $user): bool { return $user->can('articles.create'); }
    public function update(User $user, Article $article): bool { return $user->can('articles.edit') || ($user->can('articles.own.edit') && $article->user_id === $user->id); }
    public function delete(User $user, Article $article): bool { return $user->can('articles.delete') || ($user->can('articles.own.delete') && $article->user_id === $user->id); }
    public function publish(User $user, Article $article): bool { return $user->can('articles.publish'); }
    public function restore(User $user, Article $article): bool { return $user->can('articles.delete'); }
    public function forceDelete(User $user, Article $article): bool { return $user->hasRole('super-admin'); }
}
```

---

## 6. Auditoría Inmutable (Audit Trail)

### Configuración `config/auditing.php`
```php
<?php

return [
    'enabled' => env('AUDITING_ENABLED', true),
    'strict' => true,
    'user_resolver' => \App\Models\User::class,
    'auditable_type' => 'auditable_type',
    'auditable_id' => 'auditable_id',
    'user_id' => 'user_id',
    'user_type' => 'user_type',
    'tags' => 'tags',
    'timestamps' => true,
    'soft_deletes' => true,
    'serialize' => true,
    'serialize_array' => false,
    'exclude_guarded' => true,
    'exclude' => ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'],
    'include' => [],
    'threshold' => 0,
    'drivers' => [
        'database' => [
            'table' => 'audits',
            'connection' => 'mysql',
        ],
    ],
];
```

### Modelo Auditable (`app/Models/Article.php`)
```php
<?php

namespace App\Models;

use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Article extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable, HasRoles;

    protected $fillable = ['title', 'slug', 'excerpt', 'content', 'category_id', 'user_id', 'status', 'published_at', 'featured_image'];
    protected $casts = ['published_at' => 'datetime', 'tags' => 'array'];

    protected $auditInclude = ['title', 'slug', 'excerpt', 'content', 'category_id', 'status', 'published_at', 'tags'];
    protected $auditExclude = ['featured_image'];
    protected $auditEvents = ['created', 'updated', 'deleted', 'restored', 'forceDeleted'];

    public function transformAudit(array $data): array
    {
        // Hash del contenido para detectar cambios sutiles
        if (isset($data['content'])) {
            $data['content_hash'] = hash('sha256', $data['content']);
            unset($data['content']); // No guardar contenido completo en auditoría
        }
        return $data;
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function tags(): BelongsToMany { return $this->belongsToMany(Tag::class); }
}
```

---

## 7. Headers de Seguridad Completos

### Middleware `app/Http/Middleware/SecurityHeaders.php`
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $nonce = $request->attributes->get('csp_nonce');

        $headers = [
            // HTTPS
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains; preload',

            // CSP (también en middleware dedicado)
            'Content-Security-Policy' => $this->buildCSP($nonce, $request),

            // Prevención clickjacking
            'X-Frame-Options' => 'DENY',

            // MIME sniffing
            'X-Content-Type-Options' => 'nosniff',

            // Referrer
            'Referrer-Policy' => 'strict-origin-when-cross-origin',

            // Permissions Policy
            'Permissions-Policy' => 'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=(), interest-cohort=()',

            // COOP/COEP/CORP
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Embedder-Policy' => 'require-corp',
            'Cross-Origin-Resource-Policy' => 'same-origin',

            // Ocultar información servidor
            'Server' => '',
            'X-Powered-By' => '',

            // Cache control para HTML
            'Cache-Control' => $request->is('admin*') ? 'no-store, no-cache, must-revalidate, max-age=0' : 'no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        foreach ($headers as $name => $value) {
            if ($value !== '') {
                $response->headers->set($name, $value);
            } else {
                $response->headers->remove($name);
            }
        }

        return $response;
    }

    private function buildCSP(string|null $nonce, Request $request): string
    {
        // ... misma lógica que ContentSecurityPolicy middleware
    }
}
```

---

## 8. Sanitización de Archivos Subidos

### Service `app/Services/SecureFileUpload.php`
```php
<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class SecureFileUpload
{
    private array $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    private array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    private int $maxSize = 5120; // KB (5MB)
    private int $maxDimension = 2500;

    public function upload(UploadedFile $file, string $disk = 'public', string $directory = 'uploads'): string
    {
        // 1. Validar MIME real (no confiar en extension)
        $mime = $file->getMimeType();
        if (!in_array($mime, $this->allowedMimes)) {
            throw new \InvalidArgumentException('Tipo de archivo no permitido.');
        }

        // 2. Validar extensión
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $this->allowedExtensions)) {
            throw new \InvalidArgumentException('Extensión no permitida.');
        }

        // 3. Validar tamaño
        if ($file->getSize() > $this->maxSize * 1024) {
            throw new \InvalidArgumentException('Archivo demasiado grande.');
        }

        // 4. Validar contenido real (magic bytes)
        if (!$this->validateMagicBytes($file)) {
            throw new \InvalidArgumentException('Archivo corrupto o malicioso.');
        }

        // 5. Generar nombre seguro
        $filename = Str::random(40) . '.webp'; // Siempre convertir a WebP

        // 6. Procesar imagen (strip metadata, resize, convert WebP)
        $manager = new ImageManager(new Driver());
        $image = $manager->read($file->getPathname());

        // Strip EXIF/GPS metadata
        $image->strip();

        // Resize si excede dimensiones
        if ($image->width() > $this->maxDimension || $image->height() > $this->maxDimension) {
            $image->scaleDown(width: $this->maxDimension, height: $this->maxDimension);
        }

        // Guardar WebP calidad 85
        $webp = $image->toWebp(85);
        Storage::disk($disk)->put($directory . '/' . $filename, (string) $webp);

        return $directory . '/' . $filename;
    }

    private function validateMagicBytes(UploadedFile $file): bool
    {
        $handle = fopen($file->getPathname(), 'rb');
        $header = fread($handle, 12);
        fclose($handle);

        $signatures = [
            'jpeg' => [0xFF, 0xD8, 0xFF],
            'png' => [0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A],
            'webp' => ['R', 'I', 'F', 'F', null, null, null, null, 'W', 'E', 'B', 'P'],
        ];

        foreach ($signatures as $sig) {
            $match = true;
            for ($i = 0; $i < count($sig); $i++) {
                if ($sig[$i] !== null && ord($header[$i] ?? '') !== $sig[$i]) {
                    $match = false;
                    break;
                }
            }
            if ($match) return true;
        }
        return false;
    }
}
```

---

## 9. Configuración Base de Datos Segura

### Usuario Mínimo (MySQL)
```sql
-- Solo para la app Laravel
CREATE USER 'sat_ica_app'@'%' IDENTIFIED BY 'CONTRASEÑA_32_CHARS_ALEATORIA';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON `sat_ica`.* TO 'sat_ica_app'@'%';
-- NO GRANT: DROP, ALTER, CREATE, GRANT, FILE, PROCESS, SUPER, SHUTDOWN

-- Usuario solo migraciones (deploy)
CREATE USER 'sat_ica_migrate'@'%' IDENTIFIED BY 'OTRA_CONTRASEÑA_32_CHARS';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX ON `sat_ica`.* TO 'sat_ica_migrate'@'%';
-- Usar SOLO en pipeline deploy, deshabilitar después
```

### Laravel `.env` Database
```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=sat_ica
DB_USERNAME=sat_ica_app
DB_PASSWORD=*****
DB_SSL_MODE=REQUIRED  # Si hosting soporta SSL
DB_OPTIONS='{"PDO::MYSQL_ATTR_SSL_CA":"/path/to/ca.pem"}'
```

---

## 10. Logging Estructurado de Seguridad

### `config/logging.php` - Canal Security
```php
'channels' => [
    'security' => [
        'driver' => 'daily',
        'path' => storage_path('logs/security.log'),
        'level' => 'warning',
        'days' => 90,
        'permission' => 0640,
        'formatter' => \Monolog\Formatter\JsonFormatter::class,
        'formatter_with' => [
            'date_format' => 'c',
            'json_encoding_options' => JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        ],
    ],
    'audit' => [
        'driver' => 'daily',
        'path' => storage_path('logs/audit.log'),
        'level' => 'info',
        'days' => 365,
        'permission' => 0640,
        'formatter' => \Monolog\Formatter\JsonFormatter::class,
    ],
],
```

### Eventos que se Loguean (Warning/Error)
- Login fallido (IP, user_agent, email intentado)
- 2FA fallido
- Rate limit excedido
- CSP violation
- XSS/SQLi attempt detectado (validación)
- Subida archivo rechazada
- Cambio de permisos/roles
- Acceso a auditoría
- Backup fallido
- Error 500 en producción

---

## 11. Checklist de Hardening por Entorno

| Check | Development | Staging | Production |
|-------|-------------|---------|------------|
| `APP_DEBUG` | true | false | **false** |
| `APP_ENV` | local | staging | **production** |
| Telescope | enabled | enabled | **disabled** |
| Pulse | disabled | enabled | **enabled** |
| CSP Report-Only | true | true | **false** |
| Rate Limit | lax | strict | **strict** |
| 2FA | optional | required admin | **required all privileged** |
| Audit | sample | full | **full** |
| Backups | manual | daily | **daily + weekly + monthly** |
| SSL | self-signed | Let's Encrypt | **Let's Encrypt + HSTS preload** |
| DB User | root | migrate+app | **app only (min perms)** |

---

## 12. Herramientas de Verificación

```bash
# 1. Laravel Security Audit
composer require --dev enlightn/security-checker
php artisan security:check

# 2. Composer Audit
composer audit

# 3. NPM Audit
npm audit --audit-level=high

# 4. PHPStan (Static Analysis)
./vendor/bin/phpstan analyse --level=5 --memory-limit=512M

# 5. Pint (Code Style)
./vendor/bin/pint --test

# 6. Test Security Rules
./vendor/bin/pest tests/Security

# 7. CSP Evaluation (en navegador)
# Ir a: https://csp-evaluator.withgoogle.com/
# Pegar header CSP de respuesta

# 8. SSL Labs Test
# https://www.ssllabs.com/ssltest/analyze.html?d=satica.gob.pe

# 9. Security Headers Check
# https://securityheaders.com/?q=satica.gob.pe

# 10. Mozilla Observatory
# https://observatory.mozilla.org/analyze/satica.gob.pe
```

---

## 13. Rotación de Secretos (Cada 90 días)

| Secreto | Comando Rotación | Dónde Actualizar |
|---------|------------------|------------------|
| `APP_KEY` | `php artisan key:generate --force` | `.env` + `.env.production` |
| DB Password | Panel hosting / MySQL | `.env` |
| Redis Password | Panel hosting / Redis | `.env` |
| Mail Password | Proveedor email | `.env` |
| S3 Backup Keys | AWS IAM / Proveedor | `.env` |
| JWT Secret (si aplica) | `php artisan jwt:secret --force` | `.env` |

---

## 14. Referencias

- [OWASP Top 10 2023](https://owasp.org/www-project-top-ten/)
- [Laravel Security Best Practices](https://laravel.com/docs/security)
- [CSP Level 3 Spec](https://w3c.github.io/webappsec-csp/)
- [OWASP CSP Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Content_Security_Policy_Cheat_Sheet.html)
- [Mozilla Security Guidelines](https://infosec.mozilla.org/guidelines/web_security)
- [PHP Security Consortium](https://phpsec.org/)

---

**Última revisión**: $(date -u +"%Y-%m-%d")
**Responsable**: Equipo Seguridad SAT Ica
**Próxima revisión**: +90 días