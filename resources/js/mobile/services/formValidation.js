/**
 * 🌟 formValidation.js — Unified Form Validation & Field Danger Highlighting
 *
 * Provides helper functions to set and clear field error states,
 * apply danger borders, display validation text under inputs, and auto-clear on user input.
 */

/**
 * Sets an error on a specific form field or input element.
 *
 * @param {HTMLElement|string} fieldElOrId - Input element or its element ID
 * @param {string} message - Validation error message to display
 */
export function setFieldError(fieldElOrId, message) {
    if (!fieldElOrId || !message) return;
    const input = typeof fieldElOrId === 'string' ? document.getElementById(fieldElOrId) : fieldElOrId;
    if (!input) return;

    // 1. Locate the input wrapper element
    let wrapper = document.getElementById(`${input.id}-wrapper`) ||
                  (input.hasAttribute('data-input-wrapper') ? input : null) ||
                  input.closest('[data-input-wrapper="true"]') ||
                  input.closest('.focus-within\\:border-clinic-primary') ||
                  input.parentElement;

    if (wrapper) {
        wrapper.classList.add('input-field-error');
    }

    // 2. Locate the error text container
    const baseId = input.id ? input.id.replace(/-trigger$/, '') : '';
    let errorContainer = document.getElementById(`${input.id}-error`) ||
                         (baseId ? document.getElementById(`${baseId}-error`) : null) ||
                         (input.name ? document.querySelector(`[data-field-error="${input.name}"]`) : null) ||
                         wrapper?.parentElement?.querySelector('[data-field-error]') ||
                         wrapper?.nextElementSibling;

    if (errorContainer) {
        const textSpan = errorContainer.querySelector('.error-text') || errorContainer;
        textSpan.textContent = message;
        errorContainer.classList.remove('hidden');
        errorContainer.classList.add('flex');
    }

    // 3. Auto-clear error when user types or changes input
    const clearOnInput = () => {
        clearFieldError(input);
        input.removeEventListener('input', clearOnInput);
        input.removeEventListener('change', clearOnInput);
        input.removeEventListener('click', clearOnInput);
    };
    input.addEventListener('input', clearOnInput);
    input.addEventListener('change', clearOnInput);
    input.addEventListener('click', clearOnInput);
}

/**
 * Clears the error state from a specific form field.
 *
 * @param {HTMLElement|string} fieldElOrId - Input element or its element ID
 */
export function clearFieldError(fieldElOrId) {
    if (!fieldElOrId) return;
    const input = typeof fieldElOrId === 'string' ? document.getElementById(fieldElOrId) : fieldElOrId;
    if (!input) return;

    let wrapper = document.getElementById(`${input.id}-wrapper`) ||
                  (input.hasAttribute('data-input-wrapper') ? input : null) ||
                  input.closest('[data-input-wrapper="true"]') ||
                  input.closest('.focus-within\\:border-clinic-primary') ||
                  input.parentElement;

    if (wrapper) {
        wrapper.classList.remove('input-field-error');
    }

    const baseId = input.id ? input.id.replace(/-trigger$/, '') : '';
    let errorContainer = document.getElementById(`${input.id}-error`) ||
                         (baseId ? document.getElementById(`${baseId}-error`) : null) ||
                         (input.name ? document.querySelector(`[data-field-error="${input.name}"]`) : null) ||
                         wrapper?.parentElement?.querySelector('[data-field-error]') ||
                         wrapper?.nextElementSibling;

    if (errorContainer) {
        const textSpan = errorContainer.querySelector('.error-text') || errorContainer;
        textSpan.textContent = '';
        errorContainer.classList.add('hidden');
        errorContainer.classList.remove('flex');
    }
}

/**
 * Clears all error states from a form.
 *
 * @param {HTMLElement|string} formElOrId - Form element or its element ID
 */
export function clearAllErrors(formElOrId) {
    const form = typeof formElOrId === 'string' ? document.getElementById(formElOrId) : formElOrId;
    if (!form) return;

    form.querySelectorAll('.input-field-error').forEach((el) => {
        el.classList.remove('input-field-error');
    });

    form.querySelectorAll('[data-field-error], [id$="-error"]').forEach((el) => {
        const textSpan = el.querySelector('.error-text') || el;
        textSpan.textContent = '';
        el.classList.add('hidden');
        el.classList.remove('flex');
    });
}

/**
 * Maps and applies backend validation errors (from 422 response) directly to form fields.
 *
 * @param {HTMLElement|string} formElOrId - Form element or ID
 * @param {Object} errorsObj - Key-value pair of backend errors e.g. { phone: ['...'] }
 * @param {Object} [fieldMap={}] - Optional custom mapping for field names e.g. { terms_accepted: 'terms-checkbox' }
 * @returns {boolean} True if any field error was applied
 */
export function applyBackendErrors(formElOrId, errorsObj, fieldMap = {}) {
    const form = typeof formElOrId === 'string' ? document.getElementById(formElOrId) : formElOrId;
    if (!errorsObj || typeof errorsObj !== 'object') return false;

    let hasApplied = false;
    let firstInvalidInput = null;

    for (const [backendKey, messages] of Object.entries(errorsObj)) {
        const msg = Array.isArray(messages) ? messages[0] : String(messages);
        if (!msg) continue;

        let targetInput = fieldMap[backendKey]
            ? (typeof fieldMap[backendKey] === 'string' ? document.getElementById(fieldMap[backendKey]) : fieldMap[backendKey])
            : (form?.querySelector(`[name="${backendKey}"]`) || document.getElementById(backendKey));

        if (!targetInput) {
            targetInput = form?.querySelector(`[id*="${backendKey}"]`);
        }

        if (targetInput) {
            setFieldError(targetInput, msg);
            hasApplied = true;
            if (!firstInvalidInput && typeof targetInput.focus === 'function') {
                firstInvalidInput = targetInput;
            }
        }
    }

    if (firstInvalidInput) {
        firstInvalidInput.focus();
    }

    return hasApplied;
}
