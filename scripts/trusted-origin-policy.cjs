'use strict';

const { isIP } = require('node:net');
const loopbackHosts = new Set(['localhost', 'localhost.localdomain']);

function isLoopbackHost(hostname) {
    const normalized = hostname.toLowerCase().replace(/^\[|\]$/g, '');
    if (loopbackHosts.has(normalized) || normalized.endsWith('.localhost') || normalized === '0.0.0.0') return true;
    if (isIP(normalized) === 4) return normalized.startsWith('127.');
    if (isIP(normalized) === 6) return normalized === '::1' || normalized === '::';
    return false;
}

function parseTrustedOrigin(value) {
    if (typeof value !== 'string' || value.trim() === '') {
        throw new Error('An explicit trusted HTTPS origin is required.');
    }

    let url;
    try {
        url = new URL(value);
    } catch {
        throw new Error('The trusted origin is not a valid URL.');
    }

    if (url.protocol !== 'https:' || !url.hostname || url.username || url.password
        || url.pathname !== '/' || url.search || url.hash
        || isLoopbackHost(url.hostname)) {
        throw new Error('The trusted origin must be a non-loopback HTTPS origin without credentials or a path.');
    }

    return url.origin;
}

function isTrustedRequestUrl(value, trustedOrigin) {
    if (typeof value !== 'string' || typeof trustedOrigin !== 'string') return false;

    try {
        const url = new URL(value);
        return url.protocol === 'https:' && url.origin === trustedOrigin;
    } catch {
        return false;
    }
}

function resolveTrustedUrl(pathOrUrl, trustedOrigin) {
    const pinnedOrigin = parseTrustedOrigin(trustedOrigin);
    const url = new URL(pathOrUrl, pinnedOrigin);
    if (!isTrustedRequestUrl(url.href, pinnedOrigin)) {
        throw new Error('The requested URL is outside the pinned trusted origin.');
    }

    return url.href;
}

module.exports = { isTrustedRequestUrl, parseTrustedOrigin, resolveTrustedUrl };
