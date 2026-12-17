/**
 * Small named helpers for handlers that used to be inline scripts (if / loops / try).
 * Views call them through data-on-* attributes (see csp-actions.js), e.g.
 * data-on-click="dlCopyText(this, '.input-group input', 'Copied')".
 */

function toast(message) {
    if (!message) return;
    if (typeof window.toastr !== 'undefined') window.toastr.success(message);
    else if (typeof window.showToast === 'function') window.showToast(message, 'success');
}

const helpers = {
    /** Copies the text of an element: a selector inside the closest group of `from`, or an element id. */
    dlCopyText(from, selector, message) {
        let el = null;
        if (selector && selector.startsWith('#')) el = document.getElementById(selector.slice(1));
        else if (from && selector) el = (from.closest('.input-group') || document).querySelector(selector);
        if (!el || !navigator.clipboard) return;
        const text = 'value' in el && el.tagName !== 'BUTTON' ? el.value : el.textContent.trim();
        navigator.clipboard.writeText(text).then(() => toast(message)).catch(() => undefined);
    },

    /** Image skeleton: mark the image loaded and hide the placeholder before it. */
    dlImageLoaded(img) {
        img.classList.add('is-loaded');
        if (img.previousElementSibling) img.previousElementSibling.classList.add('is-skeleton-hidden');
    },

    /** Broken avatar: remove the image and show its fallback. */
    dlAvatarFallback(img, fallbackId) {
        img.remove();
        const fallback = document.getElementById(fallbackId);
        if (fallback) fallback.style.display = 'flex';
    },

    /** Broken image: swap in a default picture once. */
    dlImageDefault(img, src) {
        if (img.dataset.defaulted) return;
        img.dataset.defaulted = '1';
        img.src = src;
    },

    /** Fills an input with a random hex key. */
    dlRandomHex(inputId, bytes = 16) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const arr = new Uint8Array(bytes);
        window.crypto.getRandomValues(arr);
        input.value = Array.from(arr, (b) => b.toString(16).padStart(2, '0')).join('');
    },

    /** Native share sheet, or a message when the phone has none. */
    dlShare(title, fallbackMessage) {
        if (navigator.share) {
            navigator.share({ title, url: window.location.href }).catch(() => undefined);
        } else if (fallbackMessage) {
            window.alert(fallbackMessage);
        }
    },

    /** "Read more / less" for a clamped paragraph. */
    dlToggleClamp(button, targetId, moreText, lessText) {
        const p = document.getElementById(targetId);
        if (!p) return;
        p.classList.toggle('line-clamp-3');
        button.innerText = p.classList.contains('line-clamp-3') ? moreText : lessText;
    },

    /** Phone input: Arabic/Persian digits become Latin, everything else is dropped. */
    dlDigitsOnly(input, maxLength = 11) {
        let v = input.value;
        const digits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        for (let i = 0; i < digits.length; i++) v = v.split(digits[i]).join(String(i % 10));
        input.value = v.replace(/[^0-9]/g, '').slice(0, maxLength);
    },

    /** Sign out: forget the saved session on the phone, then open the logout page. */
    dlLogout(extraKeys = false) {
        try {
            ['myclinic_auth_token', 'myclinic_auth_user', 'myclinic_auth_guard', 'active_doctor_id', 'myclinic_selected_doctor_id']
                .forEach((key) => localStorage.removeItem(key));
            if (extraKeys) {
                localStorage.removeItem('myclinic_saved_phone');
                sessionStorage.clear();
            }
        } catch (_) { /* storage blocked */ }
        window.location.href = '/mobile/logout';
        return false;
    },

    /** Back button: go back when there is history, otherwise follow the link. */
    dlBackIfHistory(event) {
        if (window.history.length > 1) {
            event.preventDefault();
            window.history.back();
        }
    },

    /** Enter sends (Shift+Enter does not). */
    dlEnterSends(event, fnName) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            if (typeof window[fnName] === 'function') window[fnName]();
        }
    },

    /** Text made safe to put inside HTML built in a script (names, messages from the server). */
    dlEsc(value) {
        return String(value ?? '').replace(/[&<>"'`]/g, ch => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;'}[ch]));
    },

    /** A link only when it is an http(s) address; anything else (javascript: …) gives ''. */
    dlSafeUrl(value) {
        const url = String(value ?? '').trim();
        return /^https?:\/\//i.test(url) ? url : '';
    },

    /** Select that opens a page with its value: url + value + suffix. */
    dlGoWithValue(select, url, suffix = '') {
        if (select.value) window.location.href = url + encodeURIComponent(select.value) + suffix;
    },
};

Object.assign(window, helpers);

export default helpers;
