/**
 * Our own messages for a field the browser finds invalid (required, email, min, max, …).
 *
 * The browser's own bubble ("Please fill out this field.") is replaced, on every screen, by a
 * message under the field in the page's language and style: Bootstrap screens (super admin,
 * clinic web dashboard) get `is-invalid` + `invalid-feedback`; app screens get the red wrapper
 * and the error line they already use for server errors. The browser still blocks the submit;
 * only the way it tells the user changes. Messages a script set with setCustomValidity stay.
 */
(function () {
    if (typeof window === 'undefined' || window.__dlFormValidity) return;
    window.__dlFormValidity = true;

    const isEn = () => (document.documentElement.lang || '').toLowerCase().startsWith('en');

    const T = {
        ar: {
            required: 'هذا الحقل مطلوب.',
            requiredNamed: (l) => `حقل «${l}» مطلوب.`,
            choose: 'يرجى اختيار قيمة.',
            chooseNamed: (l) => `يرجى اختيار «${l}».`,
            check: 'يجب تحديد هذا الخيار للمتابعة.',
            radio: 'يرجى اختيار أحد الخيارات.',
            file: 'يرجى اختيار ملف.',
            email: 'يرجى إدخال بريد إلكتروني صحيح، مثل name@example.com.',
            url: 'يرجى إدخال رابط صحيح يبدأ بـ https://',
            tel: 'يرجى إدخال رقم هاتف صحيح.',
            number: 'يرجى إدخال رقم صحيح.',
            tooShort: (n) => `يجب ألا يقل عن ${n} حروف.`,
            tooLong: (n) => `يجب ألا يزيد عن ${n} حرفاً.`,
            min: (n) => `يجب ألا تقل القيمة عن ${n}.`,
            max: (n) => `يجب ألا تزيد القيمة عن ${n}.`,
            minDate: (n) => `يجب ألا يكون قبل ${n}.`,
            maxDate: (n) => `يجب ألا يكون بعد ${n}.`,
            step: 'القيمة غير صالحة.',
            pattern: 'الصيغة غير صحيحة.',
            invalid: 'القيمة غير صالحة.',
        },
        en: {
            required: 'This field is required.',
            requiredNamed: (l) => `${l} is required.`,
            choose: 'Please choose a value.',
            chooseNamed: (l) => `Please choose ${l}.`,
            check: 'Please tick this box to continue.',
            radio: 'Please choose one of the options.',
            file: 'Please choose a file.',
            email: 'Please enter a valid email, such as name@example.com.',
            url: 'Please enter a valid link that starts with https://',
            tel: 'Please enter a valid phone number.',
            number: 'Please enter a valid number.',
            tooShort: (n) => `Must be at least ${n} characters.`,
            tooLong: (n) => `Must be at most ${n} characters.`,
            min: (n) => `Must be ${n} or more.`,
            max: (n) => `Must be ${n} or less.`,
            minDate: (n) => `Must not be before ${n}.`,
            maxDate: (n) => `Must not be after ${n}.`,
            step: 'This value is not valid.',
            pattern: 'This format is not valid.',
            invalid: 'This value is not valid.',
        },
    };

    const DATE_TYPES = ['date', 'datetime-local', 'time', 'month', 'week'];

    function labelFor(field) {
        let label = null;
        if (field.id) {
            try { label = document.querySelector(`label[for="${CSS.escape(field.id)}"]`); } catch (e) { label = null; }
        }
        if (!label) {
            const group = field.closest('.form-group, [data-field], .field-group');
            label = group ? group.querySelector('label') : null;
        }
        if (!label || label.contains(field)) return '';
        // Icon fonts write their icon as a word ("person", "lock"): leave icons out.
        let copy = label.cloneNode(true);
        // A label split in parts (name + a side hint) is named by its first part.
        const parts = Array.prototype.filter.call(copy.children, (el) => (el.textContent || '').trim() !== '');
        const looseText = Array.prototype.some.call(copy.childNodes, (n) => n.nodeType === 3 && n.textContent.trim() !== '');
        if (parts.length > 1 && !looseText) copy = parts[0];
        copy.querySelectorAll('i, svg, img, [aria-hidden="true"], [class*="material-"], [class*="icon"], .fa, .text-danger, .required').forEach((el) => el.remove());
        const text = (copy.textContent || '').replace(/[*:：]/g, ' ').replace(/\s+/g, ' ').trim();
        return text.length > 0 && text.length <= 40 ? text : '';
    }

    function messageFor(field) {
        const v = field.validity;
        const t = isEn() ? T.en : T.ar;
        const own = field.getAttribute('data-validation-message');
        if (v.customError) return field.validationMessage;
        if (own) return own;

        const type = (field.getAttribute('type') || field.tagName).toLowerCase();
        if (v.valueMissing) {
            if (type === 'checkbox') return t.check;
            if (type === 'radio') return t.radio;
            if (type === 'file') return t.file;
            const label = labelFor(field);
            if (field.tagName === 'SELECT') return label ? t.chooseNamed(label) : t.choose;
            return label ? t.requiredNamed(label) : t.required;
        }
        if (v.typeMismatch) return t[type] || t.invalid;
        if (v.badInput) return type === 'number' ? t.number : t.invalid;
        if (v.patternMismatch) return field.getAttribute('title') || (type === 'tel' ? t.tel : t.pattern);
        if (v.tooShort) return t.tooShort(field.getAttribute('minlength'));
        if (v.tooLong) return t.tooLong(field.getAttribute('maxlength'));
        if (v.rangeUnderflow) return DATE_TYPES.includes(type) ? t.minDate(field.getAttribute('min')) : t.min(field.getAttribute('min'));
        if (v.rangeOverflow) return DATE_TYPES.includes(type) ? t.maxDate(field.getAttribute('max')) : t.max(field.getAttribute('max'));
        if (v.stepMismatch) return t.step;
        return t.invalid;
    }

    const isBootstrap = (field) => field.matches('.form-control, .custom-select, .form-select, .form-check-input, .custom-control-input')
        || !!field.closest('.form-group, .app-content, .login-content');

    // App screens wrap a field in a bordered box; the red state goes on that box.
    function appWrapper(field) {
        return (field.id && document.getElementById(`${field.id}-wrapper`))
            || field.closest('[data-input-wrapper="true"]')
            || null;
    }

    // The element the message goes after.
    function anchorFor(field) {
        const type = (field.getAttribute('type') || '').toLowerCase();
        if (type === 'checkbox' || type === 'radio') {
            return field.closest('.form-check, .custom-control, label') || field;
        }
        const group = field.closest('.input-group');
        if (group) return group;
        const next = field.nextElementSibling;
        if (next && next.classList.contains('select2')) return next;
        return appWrapper(field) || field;
    }

    // An error line the page already has for this field (server errors use it too).
    function existingLine(field) {
        const form = field.form || document;
        const byId = field.id ? document.getElementById(`${field.id}-error`) : null;
        if (byId) return byId;
        if (field.name) {
            try {
                const byName = form.querySelector(`[data-field-error="${CSS.escape(field.name)}"]`);
                if (byName) return byName;
            } catch (e) { /* ignore */ }
        }
        return null;
    }

    function show(field, message) {
        clear(field);
        const bootstrap = isBootstrap(field);
        const wrapper = appWrapper(field);

        if (wrapper) {
            wrapper.classList.add('input-field-error');
        } else {
            field.classList.add('is-invalid');
            field.__dlBorder = field.style.borderColor;
            field.style.borderColor = '#dc2626';
        }

        const line = existingLine(field);
        if (line) {
            const span = line.querySelector('.error-text') || line;
            line.dataset.dlValidityText = span.textContent;
            span.textContent = message;
            line.classList.remove('hidden', 'd-none');
            line.classList.add(bootstrap ? 'd-block' : 'flex');
            line.dataset.dlValidity = '1';
        } else {
            const msg = document.createElement('div');
            msg.className = bootstrap ? 'invalid-feedback d-block dl-validity-msg' : 'dl-validity-msg';
            msg.setAttribute('role', 'alert');
            msg.textContent = message;
            msg.style.color = '#dc2626';
            msg.style.fontSize = '12px';
            msg.style.fontWeight = '600';
            msg.style.marginTop = '6px';
            msg.style.lineHeight = '1.5';
            const anchor = anchorFor(field);
            anchor.insertAdjacentElement('afterend', msg);
            field.__dlValidityMsg = msg;
        }

        const off = () => {
            clear(field);
            field.removeEventListener('input', off);
            field.removeEventListener('change', off);
        };
        field.addEventListener('input', off);
        field.addEventListener('change', off);
    }

    function clear(field) {
        field.classList.remove('is-invalid');
        const wrapper = appWrapper(field);
        if (wrapper) wrapper.classList.remove('input-field-error');
        if (field.__dlBorder !== undefined) {
            field.style.borderColor = field.__dlBorder;
            delete field.__dlBorder;
        }
        if (field.__dlValidityMsg) {
            field.__dlValidityMsg.remove();
            field.__dlValidityMsg = null;
        }
        const line = existingLine(field);
        if (line && line.dataset.dlValidity === '1') {
            const span = line.querySelector('.error-text') || line;
            span.textContent = '';
            line.classList.add('hidden');
            line.classList.remove('flex', 'd-block');
            delete line.dataset.dlValidity;
        }
        // A radio group shares one message.
        if ((field.getAttribute('type') || '').toLowerCase() === 'radio' && field.name && field.form) {
            field.form.querySelectorAll(`input[type="radio"][name="${CSS.escape(field.name)}"]`).forEach((r) => {
                if (r !== field && r.__dlValidityMsg) { r.__dlValidityMsg.remove(); r.__dlValidityMsg = null; }
            });
        }
    }

    let batch = [];
    let scheduled = false;

    document.addEventListener('invalid', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLElement) || field.closest('[data-native-validation]')) return;
        event.preventDefault(); // no browser bubble

        // One message per radio group.
        const type = (field.getAttribute('type') || '').toLowerCase();
        if (type === 'radio' && field.name && batch.some((f) => f.name === field.name && f.type === 'radio')) return;

        show(field, messageFor(field));
        batch.push(field);

        if (!scheduled) {
            scheduled = true;
            setTimeout(() => {
                const first = batch.find((f) => f.offsetParent !== null) || batch[0];
                batch = [];
                scheduled = false;
                if (!first) return;
                const target = first.offsetParent !== null ? first : (first.nextElementSibling?.classList.contains('select2') ? first.nextElementSibling : null);
                if (target) {
                    target.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    if (target === first) {
                        try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); }
                    }
                }
            }, 0);
        }
    }, true);
})();
