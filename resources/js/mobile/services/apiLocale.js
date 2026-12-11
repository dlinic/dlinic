/**
 * Requests from the app's pages to the server's API carry the page's language.
 *
 * The API picks its language from Accept-Language, and the phone's WebView sends the
 * phone's own language there. On a phone set to English, messages the API returned to
 * an Arabic page (e.g. "Service updated.") came back in English.
 *
 * Only same-site /api/ requests that do not set Accept-Language themselves are changed.
 */

function pageLanguage() {
    const lang = (document.documentElement.getAttribute('lang') || '').trim();
    return lang !== '' ? lang : null;
}

function isOwnApiRequest(url) {
    try {
        const parsed = new URL(url, window.location.href);
        return parsed.origin === window.location.origin && parsed.pathname.startsWith('/api/');
    } catch (e) {
        return false;
    }
}

export function initApiLocale() {
    if (typeof window === 'undefined' || window.__dlinicApiLocale) return;
    window.__dlinicApiLocale = true;

    const originalFetch = window.fetch;
    if (typeof originalFetch !== 'function') return;

    const localizedFetch = function (input, init) {
        const lang = pageLanguage();
        const url = typeof input === 'string' || input instanceof URL ? String(input) : (input && input.url);
        if (!lang || !url || !isOwnApiRequest(url)) {
            return originalFetch.apply(this, arguments);
        }

        const headers = new Headers((init && init.headers) || (input instanceof Request ? input.headers : undefined));
        if (headers.has('Accept-Language')) {
            return originalFetch.apply(this, arguments);
        }
        headers.set('Accept-Language', lang);

        return originalFetch.call(this, input, { ...(init || {}), headers });
    };

    window.fetch = localizedFetch;
    globalThis.fetch = localizedFetch;
}
