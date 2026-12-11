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
import Sortable from 'sortablejs';
import { initDeudas } from './deudas';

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

// --- Organizational chart (S9) ----------------------------------------------

/*
 * Drag & drop for the admin organigrama.
 *
 * Opt-in only: SortableJS binds exclusively to elements the admin template
 * marks with `data-sortable-org`, so no other page of the site is affected.
 * The new order travels to POST /admin/org-units/reorder as JSON, with the
 * CSRF token taken from `<meta name="csrf-token">` (S3) and same-origin
 * credentials. Every action is a plain function call: no inline JavaScript and
 * no eval-compiled expressions, as the CSP requires.
 */

const ORG_LIST_SELECTOR = '[data-sortable-org]';

/**
 * Parent id declared by the list being sorted (null for root level).
 *
 * @param {Element} list
 * @returns {number|null}
 */
function orgParentId(list) {
    const raw = list.getAttribute('data-org-parent-id') ?? '';

    return raw === '' ? null : Number(raw);
}

/**
 * Ids of the direct children of the list, in their new visual order.
 *
 * @param {Element} list
 * @returns {number[]}
 */
function orgIds(list) {
    return Array.from(list.children)
        .filter((item) => item instanceof HTMLElement && item.dataset.orgId)
        .map((item) => Number(item.dataset.orgId));
}

/**
 * Announce the outcome in the admin page live region.
 *
 * @param {string} message
 */
function setOrgStatus(message) {
    document.querySelectorAll('[data-org-status]').forEach((node) => {
        node.textContent = message;
    });
}

/**
 * Renumber the visible position labels of one list after a successful swap.
 *
 * @param {Element} list
 */
function refreshOrgPositions(list) {
    let position = 1;

    Array.from(list.children).forEach((item) => {
        if (!(item instanceof HTMLElement) || !item.dataset.orgId) {
            return;
        }

        const label = item.querySelector(':scope > div [data-org-position]');

        if (label !== null) {
            label.textContent = String(position);
        }

        position += 1;
    });
}

/**
 * Persist the visual order of one list.
 *
 * @param {Element} list
 * @returns {Promise<void>}
 */
async function persistOrgOrder(list) {
    const endpoint = list.getAttribute('data-org-reorder-url');
    const ids = orgIds(list);

    if (!endpoint || ids.length === 0) {
        return;
    }

    const headers = {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (csrfToken !== '') {
        headers['X-CSRF-TOKEN'] = csrfToken;
    }

    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers,
            body: JSON.stringify({ parent_id: orgParentId(list), ids }),
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const payload = await response.json();

        refreshOrgPositions(list);
        setOrgStatus(payload.message ?? 'Orden actualizado.');
    } catch (error) {
        // The DOM and the server disagree: reload so the editor never sees an
        // order that was not persisted.
        setOrgStatus('No se pudo guardar el nuevo orden. Se recargará la página.');
        window.location.reload();
    }
}

/**
 * Enable drag & drop on every admin organigrama list present in the page.
 */
function initOrgChartSorting() {
    const lists = Array.from(document.querySelectorAll(ORG_LIST_SELECTOR));

    if (lists.length === 0) {
        return;
    }

    lists.forEach((list) => {
        Sortable.create(list, {
            handle: '[data-org-drag-handle]',
            draggable: 'li',
            animation: 150,
            onEnd: () => {
                persistOrgOrder(list);
            },
        });
    });
}

// --- Hero carousel ----------------------------------------------------------

const HERO_SELECTOR = '[data-hero-carousel]';

/**
 * Rotate the hero background between the fixed institutional photograph and
 * the active banners of the `home-hero` zone.
 *
 * Everything is server-rendered (slides, dots, links); this only toggles
 * `.is-active` and `aria-current`, so the page keeps its first slide and its
 * links with scripting off. Autoplay stops on hover, on keyboard focus, when
 * the tab is hidden and when the visitor asks for reduced motion (WCAG 2.2.2:
 * there is always a visible pause control).
 */
function initHeroCarousel() {
    const roots = Array.from(document.querySelectorAll(HERO_SELECTOR));

    roots.forEach((root) => {
        const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));

        if (slides.length < 2) {
            return;
        }

        const links = Array.from(root.querySelectorAll('[data-hero-more]'));
        const dots = Array.from(root.querySelectorAll('[data-hero-dot]'));
        const pause = root.querySelector('[data-hero-pause]');
        const pauseLabel = root.querySelector('[data-hero-pause-label]');
        const parsed = Number.parseInt(root.dataset.heroInterval ?? '', 10);
        const interval = Number.isFinite(parsed) && parsed >= 3000 ? parsed : 7000;
        const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

        let current = 0;
        let timer = null;
        let pausedByUser = reducedMotion;
        let pausedByPointer = false;

        const show = (index) => {
            current = index;
            slides.forEach((slide, position) => slide.classList.toggle('is-active', position === index));

            // The institutional copy (headline, CTAs, quick links) belongs to
            // the frontis; over a campaign creative it covers the artwork, so
            // it steps aside while a banner is on screen.
            root.classList.toggle('is-banner-slide', index > 0);
            links.forEach((link) => link.classList.toggle('is-active', Number(link.dataset.heroMore) === index));
            dots.forEach((dot, position) => dot.setAttribute('aria-current', position === index ? 'true' : 'false'));
        };

        const stop = () => {
            if (timer !== null) {
                window.clearInterval(timer);
                timer = null;
            }
        };

        const sync = () => {
            const paused = pausedByUser || pausedByPointer;

            stop();

            if (pause) {
                pause.setAttribute('aria-pressed', pausedByUser ? 'true' : 'false');
                pause.setAttribute('aria-label', pausedByUser ? 'Reanudar el carrusel' : 'Pausar el carrusel');
            }

            if (pauseLabel) {
                pauseLabel.textContent = pausedByUser ? 'Reanudar' : 'Pausar';
            }

            if (!paused && !document.hidden) {
                timer = window.setInterval(() => show((current + 1) % slides.length), interval);
            }
        };

        pause?.addEventListener('click', () => {
            pausedByUser = !pausedByUser;
            sync();
        });

        root.addEventListener('mouseenter', () => {
            pausedByPointer = true;
            sync();
        });

        root.addEventListener('mouseleave', () => {
            pausedByPointer = false;
            sync();
        });

        root.addEventListener('focusin', () => {
            pausedByPointer = true;
            sync();
        });

        root.addEventListener('focusout', (event) => {
            if (!root.contains(event.relatedTarget)) {
                pausedByPointer = false;
                sync();
            }
        });

        dots.forEach((dot, position) => {
            dot.addEventListener('click', () => {
                show(position);
                sync();
            });
        });

        document.addEventListener('visibilitychange', sync);

        root.classList.add('is-ready');

        show(0);
        sync();
    });
}

// --- Admin file inputs ------------------------------------------------------

/*
 * Weight and format check of an admin image, on selection.
 *
 * Opt-in with `data-file-max-bytes`: the browser knows the size of the chosen
 * file, the server only finds out after the transfer, so a 6 MB photograph used
 * to come back as an error once the form was already sent. The verdict goes to
 * the live regions named by `data-file-status` and `data-file-problem` — no
 * inline handlers, as the CSP requires — and a file that would be refused is
 * cleared so the form is not sent with it.
 */

const FILE_INPUT_SELECTOR = '[data-file-max-bytes]';

/**
 * Weight of a file as the editor reads it (KB under one megabyte).
 *
 * @param {number} bytes
 * @returns {string}
 */
function fileWeight(bytes) {
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
}

/**
 * Announce the weight and the format of every chosen file before it is sent.
 */
function initFileSizeHints() {
    document.querySelectorAll(FILE_INPUT_SELECTOR).forEach((input) => {
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const status = document.getElementById(input.dataset.fileStatus ?? '');
        const problem = document.getElementById(input.dataset.fileProblem ?? '');
        const limit = Number.parseInt(input.dataset.fileMaxBytes ?? '', 10);
        const accepted = (input.getAttribute('accept') ?? '')
            .split(',')
            .map((type) => type.trim())
            .filter((type) => type !== '');

        const clear = () => {
            [status, problem].forEach((node) => {
                if (node !== null) {
                    node.textContent = '';
                    node.hidden = true;
                }
            });
        };

        input.addEventListener('change', () => {
            clear();

            const file = input.files?.[0];

            if (file === undefined) {
                input.removeAttribute('aria-invalid');

                return;
            }

            const issues = [];

            if (Number.isFinite(limit) && limit > 0 && file.size > limit) {
                issues.push(`La imagen pesa ${fileWeight(file.size)} y el máximo es ${fileWeight(limit)}.`);
            }

            if (accepted.length > 0 && !accepted.includes(file.type)) {
                issues.push('El archivo tiene que ser una imagen JPG, PNG o WebP.');
            }

            if (issues.length > 0) {
                input.value = '';
                input.setAttribute('aria-invalid', 'true');

                if (problem !== null) {
                    problem.textContent = `${issues.join(' ')} Elegí otra imagen.`;
                    problem.hidden = false;
                }

                return;
            }

            input.removeAttribute('aria-invalid');

            if (status !== null) {
                status.textContent = `${file.name} · ${fileWeight(file.size)}: se guarda al enviar el formulario.`;
                status.hidden = false;
            }
        });
    });
}

// --- Alpine -----------------------------------------------------------------

// Optional console handle, mirroring the upstream Alpine docs.
window.Alpine = Alpine;

const startAlpine = () => {
    initOrgChartSorting();
    initHeroCarousel();
    initFileSizeHints();
    initDeudas();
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
