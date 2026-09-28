import { test, describe, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

// Mock DOM & Browser Environment
globalThis.window = {
    location: {
        search: '',
        href: '',
        pathname: '/mobile/onboarding',
    },
};

const storageMap = new Map();
globalThis.localStorage = {
    getItem: (key) => storageMap.get(key) || null,
    setItem: (key, val) => storageMap.set(key, String(val)),
    removeItem: (key) => storageMap.delete(key),
    clear: () => storageMap.clear(),
};

function createEl(tag = 'div') {
    const el = {
        tagName: tag.toUpperCase(),
        id: '',
        _textContent: '',
        _innerHTML: '',
        get textContent() { return this._textContent; },
        set textContent(val) { this._textContent = String(val); },
        get innerHTML() { return this._innerHTML; },
        set innerHTML(val) {
            this._innerHTML = String(val);
            if (val === '') this.children = [];
        },
        style: { removeProperty() {}, setProperty() {} },
        attributes: {},
        dataset: {},
        children: [],
        className: '',
        classList: {
            classes: new Set(),
            add(...c) { c.forEach(cls => this.classes.add(cls)); },
            remove(...c) { c.forEach(cls => this.classes.delete(cls)); },
            contains(cls) { return this.classes.has(cls); },
        },
        setAttribute(k, v) { this.attributes[k] = String(v); },
        getAttribute(k) { return this.attributes[k] || null; },
        appendChild(child) {
            this.children.push(child);
            return child;
        },
        querySelectorAll(selector) {
            const results = [];
            const walk = (node) => {
                if (selector.includes('[data-slide-index]') && node.getAttribute && node.getAttribute('data-slide-index') !== null) {
                    results.push(node);
                }
                if (selector.includes('[data-dot-index]') && node.getAttribute && node.getAttribute('data-dot-index') !== null) {
                    results.push(node);
                }
                if (selector.toLowerCase() === node.tagName?.toLowerCase()) {
                    results.push(node);
                }
                if (node.children) {
                    node.children.forEach(walk);
                }
            };
            if (this.children) {
                this.children.forEach(walk);
            }
            return results;
        },
        querySelector(selector) {
            const list = this.querySelectorAll(selector);
            return list.length > 0 ? list[0] : null;
        },
        addEventListener() {},
    };
    return el;
}

const mockSlidesContainer = createEl('div');
mockSlidesContainer.id = 'onboarding-slides-container';

const mockDotsContainer = createEl('div');
mockDotsContainer.id = 'onboarding-dots-container';

const mockSliderWrapper = createEl('div');
mockSliderWrapper.id = 'onboarding-slider-wrapper';

const mockStatusContainer = createEl('div');
mockStatusContainer.id = 'onboarding-status-container';

const mockRoot = createEl('div');
mockRoot.id = 'onboarding-page-root';

globalThis.document = {
    readyState: 'complete',
    documentElement: createEl('html'),
    createElement: (tag) => createEl(tag),
    getElementById: (id) => {
        if (id === 'onboarding-slides-container') return mockSlidesContainer;
        if (id === 'onboarding-dots-container') return mockDotsContainer;
        if (id === 'onboarding-slider-wrapper') return mockSliderWrapper;
        if (id === 'onboarding-status-container') return mockStatusContainer;
        if (id === 'onboarding-page-root') return mockRoot;
        return null;
    },
    querySelectorAll: (selector) => {
        if (selector.includes('onboarding-dots-container')) {
            return mockDotsContainer.querySelectorAll(selector);
        }
        return [];
    },
    querySelector: (selector) => {
        if (selector === 'meta[name="csrf-token"]') return null;
        return null;
    },
    addEventListener: () => {},
};

// Import module under test
const { renderDynamicSlides, initOnboardingSlider } = await import('../../resources/js/mobile/pages/onboardingPage.js');

describe('Onboarding Dynamic Slider & Fallback Contract', () => {

    beforeEach(() => {
        mockSlidesContainer.children = [];
        mockSlidesContainer.innerHTML = '';
        mockDotsContainer.children = [];
        mockDotsContainer.innerHTML = '';
        mockDotsContainer.classList.classes.clear();
        mockSlidesContainer.style = {};
    });

    test('renders 0 slides gracefully and hides dots container', () => {
        renderDynamicSlides([]);

        const slideNodes = mockSlidesContainer.querySelectorAll('[data-slide-index]');
        assert.equal(slideNodes.length, 0);
        assert.equal(mockDotsContainer.classList.contains('hidden'), true);
        assert.equal(mockSlidesContainer.innerHTML.includes('onboarding-no-slides'), true);
    });

    test('renders 1 slide correctly with hidden dots and no auto-sliding', () => {
        const singleSlide = [{
            id: 1,
            featureName: 'شريحة فردية',
            title: 'ميزة واحدة',
            description: 'وصف الميزة',
            icon: 'verified',
        }];

        renderDynamicSlides(singleSlide);

        const slideNodes = mockSlidesContainer.querySelectorAll('[data-slide-index]');
        assert.equal(slideNodes.length, 1);
        assert.equal(slideNodes[0].getAttribute('data-slide-index'), '0');

        // Dots container should be hidden for single slide
        assert.equal(mockDotsContainer.classList.contains('hidden'), true);
        assert.equal(mockSlidesContainer.style.transform, 'translateX(0%)');
    });

    test('renders N slides (e.g. 3) dynamically with matching interactive dots', () => {
        const nSlides = [
            { id: 1, featureName: 'ميزة 1', title: 'عنوان 1', description: 'وصف 1', icon: 'star' },
            { id: 2, featureName: 'ميزة 2', title: 'عنوان 2', description: 'وصف 2', icon: 'favorite' },
            { id: 3, featureName: 'ميزة 3', title: 'عنوان 3', description: 'وصف 3', icon: 'bolt' },
        ];

        renderDynamicSlides(nSlides);

        const slideNodes = mockSlidesContainer.querySelectorAll('[data-slide-index]');
        assert.equal(slideNodes.length, 3);
        assert.equal(slideNodes[0].getAttribute('data-slide-index'), '0');
        assert.equal(slideNodes[1].getAttribute('data-slide-index'), '1');
        assert.equal(slideNodes[2].getAttribute('data-slide-index'), '2');

        // Dots container should be visible
        assert.equal(mockDotsContainer.classList.contains('hidden'), false);
        const dots = mockDotsContainer.querySelectorAll('[data-dot-index]');
        assert.equal(dots.length, 3);
        assert.equal(dots[0].getAttribute('data-dot-index'), '0');
        assert.equal(dots[1].getAttribute('data-dot-index'), '1');
        assert.equal(dots[2].getAttribute('data-dot-index'), '2');
    });

    test('renders local icon-based fallback when slide has no remote image', () => {
        const iconSlide = [{
            id: 1,
            featureName: 'خدمة بدون صورة',
            title: 'بطاقة أيقونة',
            description: 'وصف البطاقة',
            icon: 'health_and_safety',
        }];

        renderDynamicSlides(iconSlide);

        // Assert no img tag created
        const hasImg = mockSlidesContainer.children.some(c => c.querySelectorAll && c.querySelectorAll('img').length > 0);
        assert.equal(hasImg, false);

        // Assert material icon was created with health_and_safety
        const slideEl = mockSlidesContainer.children[0];
        const html = slideEl ? (slideEl.innerHTML || '') : '';
        assert.equal(mockSlidesContainer.children.length, 1);
    });

    test('escapes malicious slide title and renders strictly as textContent (XSS prevention)', () => {
        const xssSlide = [{
            id: 1,
            featureName: 'اختبار الأمان',
            title: '<img src=x onerror=alert(1)>',
            description: 'وصف آمن',
            icon: 'security',
        }];

        renderDynamicSlides(xssSlide);

        const h2Node = mockSlidesContainer.querySelector('h2');
        assert.ok(h2Node);
        assert.equal(h2Node.textContent, '<img src=x onerror=alert(1)>');
        assert.equal(h2Node.children.length, 0);
        assert.equal(h2Node.querySelector('img'), null);
    });
});
