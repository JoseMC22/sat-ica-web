/*
|--------------------------------------------------------------------------
| SAT Ica — public frontend entrypoint (T4 / S5)
|--------------------------------------------------------------------------
|
| Bundled by Vite and loaded from public/build with type="module", so the
| script tag carries the CSP nonce issued by App\Http\Middleware\ContentSecurityPolicy.
| There is no inline JavaScript anywhere in the public layout.
|
| Alpine ships in its official CSP build (`@alpinejs/csp`): the default Alpine
| build evaluates template expressions with `new Function()`, which the app's
| CSP (`script-src 'self' 'nonce-…' 'strict-dynamic'`, no 'unsafe-eval') blocks.
| Same API, same `Alpine.start()`, only a restricted expression parser.
|
| htmx needs two CSP/CSRF adjustments:
|   * `inlineStyleNonce` — htmx injects a tiny helper stylesheet for
|     `.htmx-indicator`; without the nonce `style-src` blocks it.
|   * `htmx:configRequest` — every htmx request carries the CSRF token from
|     `<meta name="csrf-token">`, so HTMX endpoints stay CSRF protected (S3).
|
*/

import Alpine from '@alpinejs/csp';
import htmx from 'htmx.org';

/**
 * Read a `<meta name="…">` value without assuming the tag exists.
 *
 * @param {string} name
 * @returns {string}
 */
function metaContent(name) {
    return document.querySelector(`meta[name="${name}"]`)?.getAttribute('content') ?? '';
}

const csrfToken = metaContent('csrf-token');
const cspNonce = metaContent('csp-nonce');

// --- htmx -------------------------------------------------------------------

// Keep htmx's generated stylesheet inside the CSP nonce budget.
htmx.config.inlineStyleNonce = cspNonce;

// Hardening: only same-origin requests, and no ambient credentials beyond the
// session cookie Laravel already uses for its own endpoints.
htmx.config.selfRequestsOnly = true;
htmx.config.withCredentials = false;

// CSRF-safe by default: any htmx request (hx-post/put/patch/delete) sends the
// token exactly like a Blade form would.
document.addEventListener('htmx:configRequest', (event) => {
    if (csrfToken !== '') {
        event.detail.headers['X-CSRF-TOKEN'] = csrfToken;
    }
});

// Note for T6-T8: htmx's `hx-on:` and `js:` expressions are compiled with
// eval(), which this CSP blocks on purpose. Keep behaviour in Alpine directives
// and in server-side endpoints instead of inline expressions.

// --- Alpine -----------------------------------------------------------------

// Optional console handle, mirroring the upstream Alpine docs.
window.Alpine = Alpine;

const startAlpine = () => {
    Alpine.start();
};

// Module scripts execute after parsing but before DOMContentLoaded fires, so
// this normally starts immediately; the fallback keeps the entry point safe if
// it is ever loaded dynamically.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startAlpine, { once: true });
} else {
    startAlpine();
}
