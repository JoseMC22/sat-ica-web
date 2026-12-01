# SAT Ica — Design System (sincronizado de fuentes del proyecto)

Fuente principal: `resources/css/app.css` (Tailwind 4, `@theme`). Layout: `resources/views/layouts/public.blade.php`. Componentes: `resources/views/components/`.

## Colores — marca institucional (oklch)

| Token | Valor |
| --- | --- |
| `--color-brand-50` | `oklch(97.4% 0.015 250)` |
| `--color-brand-100` | `oklch(94.2% 0.032 250)` |
| `--color-brand-200` | `oklch(88.6% 0.062 250)` |
| `--color-brand-300` | `oklch(79.8% 0.096 250)` |
| `--color-brand-400` | `oklch(68.5% 0.125 252)` |
| `--color-brand-500` | `oklch(56.2% 0.142 254)` |
| `--color-brand-600` | `oklch(46.8% 0.136 255)` |
| `--color-brand-700` | `oklch(39.5% 0.118 255)` |
| `--color-brand-800` | `oklch(32.4% 0.096 255)` |
| `--color-brand-900` | `oklch(26.1% 0.075 255)` |
| `--color-brand-950` | `oklch(19.5% 0.055 255)` |

Fuente: `resources/css/app.css`. Uso: acciones primarias, títulos, enlaces; los tonos de texto brand-700/800 superan 4.5:1 contra blanco.

## Colores — acento teal (secundario, nunca única señal)

| Token | Valor |
| --- | --- |
| `--color-accent-50` | `oklch(97.6% 0.018 195)` |
| `--color-accent-100` | `oklch(94.4% 0.038 195)` |
| `--color-accent-200` | `oklch(89.2% 0.062 196)` |
| `--color-accent-300` | `oklch(81.4% 0.084 197)` |
| `--color-accent-400` | `oklch(71.6% 0.093 198)` |
| `--color-accent-500` | `oklch(61.2% 0.09 199)` |
| `--color-accent-600` | `oklch(51.4% 0.078 199)` |
| `--color-accent-700` | `oklch(43.2% 0.062 199)` |
| `--color-accent-800` | `oklch(35.6% 0.05 199)` |
| `--color-accent-900` | `oklch(29.1% 0.04 199)` |

Fuente: `resources/css/app.css`.

## Colores — neutros (grises fríos, baja croma)

| Token | Valor |
| --- | --- |
| `--color-ink-50` | `oklch(98.6% 0.002 250)` |
| `--color-ink-100` | `oklch(96.4% 0.003 250)` |
| `--color-ink-200` | `oklch(92.2% 0.005 250)` |
| `--color-ink-300` | `oklch(86.4% 0.007 250)` |
| `--color-ink-400` | `oklch(72.1% 0.01 250)` |
| `--color-ink-500` | `oklch(57.6% 0.012 250)` |
| `--color-ink-600` | `oklch(47.4% 0.013 250)` |
| `--color-ink-700` | `oklch(37.8% 0.014 252)` |
| `--color-ink-800` | `oklch(28.2% 0.014 252)` |
| `--color-ink-900` | `oklch(21.4% 0.014 254)` |
| `--color-ink-950` | `oklch(15.6% 0.012 254)` |

Fuente: `resources/css/app.css`.

## Tipografía

| Token | Valor |
| --- | --- |
| `--font-sans` | `'Instrument Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji'` |
| `--text-fluid-sm` | `clamp(0.875rem, 0.82rem + 0.22vw, 1rem)` (line-height 1.55) |
| `--text-fluid-base` | `clamp(1rem, 0.94rem + 0.4vw, 1.125rem)` (line-height 1.65) |
| `--text-fluid-lead` | `clamp(1.125rem, 1rem + 0.6vw, 1.375rem)` (line-height 1.5) |
| `--text-fluid-title` | `clamp(1.5rem, 1.15rem + 1.6vw, 2.25rem)` (line-height 1.2) |
| `--text-fluid-display` | `clamp(2rem, 1.35rem + 3vw, 3.5rem)` (line-height 1.1, letter-spacing -0.02em) |

Fuente: `resources/css/app.css`. Fuente auto-hospedada, sin CDNs (contrato CSP). Escala fluida con clamp: sin media queries de tamaño.

## Espaciado y ritmo

| Token | Valor |
| --- | --- |
| `--spacing-gutter` | `1rem` |
| `--spacing-section` | `3rem` |

Fuente: `resources/css/app.css`. Ritmo de 8pt: pasos pares de la escala 4px (2=8px, 4=16px, 6=24px, 8=32px, 12=48px, 16=64px).

## Focus y motion

| Token | Valor |
| --- | --- |
| `--focus-ring-color` | `oklch(52% 0.16 255)` |
| `--focus-ring-width` | `3px` |
| `--focus-ring-offset` | `2px` |

Fuente: `resources/css/app.css` (`@layer base :root`). Reglas: un solo indicador de focus visible (`:focus-visible` outline); `scroll-behavior: smooth` solo bajo `prefers-reduced-motion: no-preference`; media query global que anula animaciones bajo `prefers-reduced-motion: reduce`; `scroll-mt-28` en secciones ancla bajo header sticky.

## Componentes y convenciones del layout

Fuente: `resources/views/layouts/public.blade.php`, `resources/views/components/`, `resources/views/welcome.blade.php`.

- Header sticky `top-0 z-40`, `bg-white/95 backdrop-blur`, borde inferior `ink-200`. Logo: cuadrado brand-700 con "SAT" + nombre en dos líneas.
- Secciones alternan `bg-white` / `bg-ink-50`, contenedor `max-w-6xl px-gutter py-section`.
- Encabezado de sección (`x-section-heading`): eyebrow uppercase `tracking-widest` en brand-700, título `text-fluid-title` bold, lead `text-fluid-lead` ink-700.
- Tarjetas (`x-card`): `rounded-xl border border-ink-200 bg-white p-6 shadow-sm`; badges (`x-status-badge`): pill con borde y punto de color.
- Botones (`x-button-link`): primario relleno brand, secundario con borde `border-brand-700 text-brand-800 hover:bg-brand-50`; en fondo oscuro, borde blanco translúcido (`onDark`).
- Footer `bg-ink-50` con 3 columnas: marca, enlaces institucionales, transparencia/acceso.
- Todo el texto institucional es en español; cero JS inline y cero CSS inline (CSP con nonce).

## Superficie administrativa

Fuente: `resources/views/admin/`, `resources/css/app.css` (bloques `Admin sign-in` y `Admin articles`).

- **Sign-in (`/admin`)**: página completa sin chrome de panel. Pared de marca (`.wall`, foto `frontis.jpeg` bajo degradado brand) + tarjeta (`.card`, `rounded-16px`, borde `ink-200`, sombra suave) con campos `.field` (`rounded-10px`, borde `ink-300`) y `.btn-primary` (relleno `brand-700`, alto mínimo 44px). Pie `.form-foot` con enlace al portal.
- **Módulo de noticias (`/admin/articles`)**: superficie de trabajo del personal de prensa. Misma paleta y tipografía que el sitio público; densidad alta (filas de tabla 44px), estados con badge de color + etiqueta textual (nunca solo color), filtros en una barra propia y el formulario de alta como panel lateral o columna dedicada.
- **Cabecera de módulo**: logo institucional + nombre del módulo a la izquierda, usuario y salida a la derecha; sticky `top-0`, fondo `bg-white/95` con `backdrop-blur`, borde inferior `ink-200` (mismo patrón que el sitio público).
