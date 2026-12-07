import { afterEach, describe, expect, it, vi } from 'vitest';

import { closeDrawer, openDrawer } from '../../../resources/js/mobile/services/drawerManager.js';

function fakeElement(classes) {
  const set = new Set(classes);
  const attrs = {};
  return {
    classList: {
      add: (...c) => c.forEach((x) => set.add(x)),
      remove: (...c) => c.forEach((x) => set.delete(x)),
      contains: (c) => set.has(c),
    },
    setAttribute: (k, v) => { attrs[k] = v; },
    getAttribute: (k) => attrs[k] ?? null,
    classes: set,
  };
}

function mountDrawer() {
  // Same classes as resources/views/components/mobile/side-drawer.blade.php
  const panel = fakeElement(['absolute', 'rtl:translate-x-full', 'ltr:-translate-x-full', 'transition-transform']);
  const backdrop = fakeElement(['opacity-0', 'pointer-events-none']);
  const container = fakeElement(['hidden', 'pointer-events-none']);
  container.querySelector = (sel) => (sel === '[data-drawer-panel]' ? panel : backdrop);
  globalThis.document = { getElementById: (id) => (id === 'side-drawer-container' ? container : null) };

  return { panel, backdrop, container };
}

describe('side drawer', () => {
  afterEach(() => {
    vi.useRealTimers();
    delete globalThis.document;
  });

  it('removes the direction-aware hidden classes so the panel slides in', () => {
    vi.useFakeTimers();
    const { panel, backdrop } = mountDrawer();

    openDrawer();
    vi.advanceTimersByTime(20);

    expect(backdrop.classList.contains('opacity-100')).toBe(true);
    expect(panel.classList.contains('translate-x-0')).toBe(true);
    expect(panel.classList.contains('rtl:translate-x-full')).toBe(false);
    expect(panel.classList.contains('ltr:-translate-x-full')).toBe(false);
  });

  it('puts the hidden classes back when closing', () => {
    vi.useFakeTimers();
    const { panel, container } = mountDrawer();

    openDrawer();
    vi.advanceTimersByTime(20);
    closeDrawer();
    vi.advanceTimersByTime(400);

    expect(panel.classList.contains('translate-x-0')).toBe(false);
    expect(panel.classList.contains('rtl:translate-x-full')).toBe(true);
    expect(panel.classList.contains('ltr:-translate-x-full')).toBe(true);
    expect(container.classList.contains('hidden')).toBe(true);
  });
});
