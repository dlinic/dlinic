/**
 * CSP-safe replacement for inline event handlers (onclick="…", onsubmit="…").
 *
 * Views write the same code in a data attribute: data-on-click="openModal(5, 'x', this)".
 * This file reads it with a small interpreter — never eval / new Function — so pages run
 * under a Content-Security-Policy without 'unsafe-inline'. It understands only:
 *
 *   calls and property chains   fn(a, b) · window.fn(this) · document.getElementById('x').click()
 *   values                      'text' "text" 12 true false null undefined this event window
 *                               { key: value, … } [a, b] and any global name (document, navigator, …)
 *   a && b                      b runs only when a is truthy (window.fn && window.fn())
 *   !a                          negation
 *   target.prop = value         simple assignment
 *   return false                cancel the default action
 *   return <expr>               cancel when the value is false (return confirm('…'))
 *   statements separated by ;
 *
 * eval, Function, timers and HTML-writing properties are refused. Handlers that need more
 * (if / loops / arithmetic) live in page scripts as named functions.
 */

import './csp-helpers.js';
import './form-validity.js';

const EVENTS = ['click', 'change', 'submit', 'input', 'keydown', 'keyup'];
const NON_BUBBLING = ['load', 'error'];
const BLOCKED = new Set([
    'eval', 'Function', 'constructor', '__proto__', 'prototype', 'setTimeout', 'setInterval',
    'execScript', 'innerHTML', 'outerHTML', 'insertAdjacentHTML', 'srcdoc', 'write', 'writeln',
    'importScripts', 'createContextualFragment',
    // No network calls, storage or navigation to an arbitrary address from markup: the screens
    // only call their own functions (a quote slipping into stored text must not open these).
    'fetch', 'XMLHttpRequest', 'WebSocket', 'EventSource', 'Worker', 'SharedWorker', 'sendBeacon',
    'postMessage', 'open', 'cookie', 'localStorage', 'sessionStorage', 'indexedDB', 'cookieStore',
    'href', 'assign', 'replace', 'action', 'formAction', 'setAttribute', 'append', 'appendChild',
]);
const cache = new Map();

function tokenize(source) {
    const tokens = [];
    let i = 0;
    while (i < source.length) {
        const ch = source[i];
        if (/\s/.test(ch)) { i++; continue; }
        if (ch === '"' || ch === "'") {
            let value = '';
            i++;
            while (i < source.length && source[i] !== ch) {
                if (source[i] === '\\' && i + 1 < source.length) {
                    const next = source[i + 1];
                    if (next === 'u' && /^[0-9a-fA-F]{4}$/.test(source.slice(i + 2, i + 6))) {
                        value += String.fromCharCode(parseInt(source.slice(i + 2, i + 6), 16));
                        i += 6;
                        continue;
                    }
                    value += next === 'n' ? '\n' : next === 't' ? '\t' : next;
                    i += 2;
                    continue;
                }
                value += source[i++];
            }
            if (source[i] !== ch) throw new Error('unterminated string');
            i++;
            tokens.push({ t: 'str', v: value });
            continue;
        }
        const num = /^\d+(\.\d+)?/.exec(source.slice(i));
        if (num) {
            tokens.push({ t: 'num', v: Number(num[0]) });
            i += num[0].length;
            continue;
        }
        const ident = /^[A-Za-z_$][\w$]*/.exec(source.slice(i));
        if (ident) {
            tokens.push({ t: 'id', v: ident[0] });
            i += ident[0].length;
            continue;
        }
        if (source.startsWith('&&', i)) { tokens.push({ t: '&&' }); i += 2; continue; }
        if (ch === '=' && source[i + 1] !== '=') { tokens.push({ t: '=' }); i++; continue; }
        if ('().,;{}[]:!-'.includes(ch)) { tokens.push({ t: ch }); i++; continue; }
        throw new Error(`unexpected "${ch}"`);
    }
    return tokens;
}

function parse(source) {
    if (cache.has(source)) return cache.get(source);
    const tokens = tokenize(source);
    let p = 0;
    const peek = (type, value) => tokens[p] && tokens[p].t === type && (value === undefined || tokens[p].v === value);
    const expect = (type) => {
        if (!tokens[p] || tokens[p].t !== type) throw new Error(`expected ${type}`);
        return tokens[p++];
    };
    const name = (value) => {
        if (BLOCKED.has(value)) throw new Error(`"${value}" is not allowed`);
        return value;
    };

    function primary() {
        if (peek('str') || peek('num')) return { k: 'lit', v: tokens[p++].v };
        if (peek('-')) { p++; return { k: 'lit', v: -expect('num').v }; }
        if (peek('!')) { p++; return { k: 'not', e: postfix() }; }
        if (peek('{')) {
            p++;
            const props = [];
            while (!peek('}')) {
                const key = peek('str') ? tokens[p++].v : expect('id').v;
                expect(':');
                props.push([name(key), expression()]);
                if (peek(',')) p++;
                else break;
            }
            expect('}');
            return { k: 'obj', props };
        }
        if (peek('[')) {
            p++;
            const items = [];
            while (!peek(']')) {
                items.push(expression());
                if (peek(',')) p++;
                else break;
            }
            expect(']');
            return { k: 'arr', items };
        }
        if (peek('(')) { p++; const e = expression(); expect(')'); return e; }
        const id = expect('id').v;
        if (id === 'true') return { k: 'lit', v: true };
        if (id === 'false') return { k: 'lit', v: false };
        if (id === 'null') return { k: 'lit', v: null };
        if (id === 'undefined') return { k: 'lit', v: undefined };
        return { k: 'id', v: name(id) };
    }

    function postfix() {
        let node = primary();
        for (;;) {
            if (peek('.')) { p++; node = { k: 'get', o: node, v: name(expect('id').v) }; continue; }
            if (peek('(')) {
                p++;
                const args = [];
                if (!peek(')')) {
                    args.push(expression());
                    while (peek(',')) { p++; args.push(expression()); }
                }
                expect(')');
                node = { k: 'call', f: node, args };
                continue;
            }
            return node;
        }
    }

    function expression() {
        let node = postfix();
        while (peek('&&')) { p++; node = { k: 'and', a: node, b: postfix() }; }
        return node;
    }

    const statements = [];
    while (p < tokens.length) {
        if (peek(';')) { p++; continue; }
        if (peek('id', 'return')) {
            p++;
            statements.push({ k: 'return', e: (peek(';') || p >= tokens.length) ? { k: 'lit', v: undefined } : expression() });
            continue;
        }
        const target = expression();
        if (peek('=')) {
            p++;
            if (target.k !== 'get') throw new Error('can only assign to a property');
            statements.push({ k: 'set', o: target.o, v: target.v, e: expression() });
            continue;
        }
        statements.push({ k: 'expr', e: target });
    }
    cache.set(source, statements);
    return statements;
}

function evaluate(node, ctx) {
    switch (node.k) {
        case 'lit': return node.v;
        case 'not': return !evaluate(node.e, ctx);
        case 'and': return evaluate(node.a, ctx) && evaluate(node.b, ctx);
        case 'arr': return node.items.map((e) => evaluate(e, ctx));
        case 'obj': return Object.fromEntries(node.props.map(([key, e]) => [key, evaluate(e, ctx)]));
        case 'id':
            if (node.v === 'this') return ctx.element;
            if (node.v === 'event') return ctx.event;
            if (node.v === 'window') return window;
            return window[node.v];
        case 'get': {
            const owner = evaluate(node.o, ctx);
            return owner == null ? undefined : owner[node.v];
        }
        case 'call': {
            let owner = window;
            let fn;
            if (node.f.k === 'get') {
                owner = evaluate(node.f.o, ctx);
                fn = owner == null ? undefined : owner[node.f.v];
            } else {
                fn = evaluate(node.f, ctx);
            }
            if (typeof fn !== 'function') throw new Error('not a function');
            if (fn === window.eval || fn === Function) throw new Error('blocked');
            return fn.apply(owner, node.args.map((a) => evaluate(a, ctx)));
        }
        default: throw new Error(`unknown node ${node.k}`);
    }
}

/** Runs one element's handler; returns false when the default action must be cancelled. */
function runHandler(element, attr, event) {
    const source = element.getAttribute(attr);
    if (!source) return true;
    const ctx = { element, event };
    try {
        for (const s of parse(source)) {
            if (s.k === 'return') return evaluate(s.e, ctx) !== false;
            if (s.k === 'set') {
                const owner = evaluate(s.o, ctx);
                if (owner != null) owner[s.v] = evaluate(s.e, ctx);
                continue;
            }
            evaluate(s.e, ctx);
        }
    } catch (error) {
        console.warn(`[csp-actions] ${attr}="${source}": ${error.message}`);
    }
    return true;
}

function dispatch(event, type) {
    const attr = `data-on-${type}`;
    let node = event.target instanceof Element ? event.target : event.target?.parentElement;
    while (node && node !== document.documentElement) {
        if (node.hasAttribute(attr)) {
            if (!runHandler(node, attr, event)) event.preventDefault();
            if (event.cancelBubble) return;
        }
        node = node.parentElement;
    }
}

function runNonBubbling(element, type, event) {
    const attr = `data-on-${type}`;
    if (element.hasAttribute && element.hasAttribute(attr)) runHandler(element, attr, event);
}

function install() {
    if (window.__cspActionsInstalled) return;
    window.__cspActionsInstalled = true;

    // Capture phase: these handlers run before listeners on the page's own elements, so an
    // event.stopPropagation() in a handler still keeps the event from reaching a parent's listener,
    // as it did with inline onclick.
    EVENTS.forEach((type) => document.addEventListener(type, (event) => dispatch(event, type), true));

    // load / error do not bubble: listen in the capture phase.
    NON_BUBBLING.forEach((type) => document.addEventListener(type, (event) => {
        if (event.target instanceof Element) runNonBubbling(event.target, type, event);
    }, true));

    // Images that finished before this script ran never fire again: replay their event.
    const replay = () => {
        document.querySelectorAll('img[data-on-load], img[data-on-error]').forEach((img) => {
            if (!img.complete || img.dataset.cspReplayed) return;
            img.dataset.cspReplayed = '1';
            const type = img.naturalWidth > 0 ? 'load' : 'error';
            runNonBubbling(img, type, new Event(type));
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', replay);
    else replay();
    window.addEventListener('load', replay);
    document.addEventListener('mobile:navigated', replay);
}

if (typeof document !== 'undefined') install();

export { parse as parseHandler, runHandler };
