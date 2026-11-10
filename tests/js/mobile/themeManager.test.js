import { afterEach, describe, expect, it, vi } from 'vitest';
import { applyClinicColors } from '../../../resources/js/mobile/services/themeManager.js';

describe('clinic theme border colors', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('keeps borders neutral when branding includes a dark secondary color', () => {
    const style = {
      setProperty: vi.fn(),
      removeProperty: vi.fn(),
    };
    const root = {
      style,
      classList: { contains: vi.fn(() => false) },
    };

    vi.stubGlobal('document', { documentElement: root });
    vi.stubGlobal('window', { __appMode: 'white_label' });

    applyClinicColors({
      primary_color: '#0875D1',
      secondary_color: '#111827',
    }, false);

    expect(style.setProperty).not.toHaveBeenCalledWith('--clinic-border', expect.anything());
    expect(style.removeProperty).toHaveBeenCalledWith('--clinic-border');
    expect(style.removeProperty).toHaveBeenCalledWith('--clinic-border-subtle');
  });
});
