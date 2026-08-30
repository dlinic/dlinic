import '../resources/css/app.css';
import { handleGlobalClick } from '../stories/GlobalRouter.js';
import { applyClinicThemeConfig } from '../resources/js/mobile/services/themeManager.js';

// Global Interaction Router for Storybook
if (typeof window !== 'undefined') {
  window.addEventListener('click', handleGlobalClick, { capture: true });
}

// Ensure Google Fonts are loaded
if (typeof document !== 'undefined') {
  if (!document.getElementById('google-fonts-arabic')) {
    const fontLink = document.createElement('link');
    fontLink.id = 'google-fonts-arabic';
    fontLink.rel = 'stylesheet';
    fontLink.href = 'https://fonts.googleapis.com/css2?family=Alexandria:wght@300;400;500;600;700;800;900&family=Almarai:wght@300;400;700;800&family=Cairo:wght@300;400;500;600;700;800;900&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Readex+Pro:wght@300;400;500;600;700&family=Tajawal:wght@300;400;500;700;800;900&display=swap';
    document.head.appendChild(fontLink);
  }
  if (!document.getElementById('google-fonts-icons')) {
    const fontIcons = document.createElement('link');
    fontIcons.id = 'google-fonts-icons';
    fontIcons.rel = 'stylesheet';
    fontIcons.href = 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200';
    document.head.appendChild(fontIcons);
  }
}

/** @type { import('@storybook/html-vite').Preview } */
const preview = {
  parameters: {
    layout: 'centered',
    options: {
      storySort: (a, b) => {
        const getCategoryNumber = (title) => {
          const cat = title.split('/')[0] || '';
          const match = cat.match(/^(\d+)/);
          return match ? parseInt(match[1], 10) : 999;
        };

        const numA = getCategoryNumber(a.title);
        const numB = getCategoryNumber(b.title);

        if (numA !== numB) {
          return numA - numB;
        }

        return a.title.localeCompare(b.title, 'ar', { numeric: true });
      },
    },
    controls: {
      matchers: {
        color: /(background|color)$/i,
        date: /Date$/i,
      },
    },
    backgrounds: {
      default: 'clinic-light',
      values: [
        { name: 'clinic-light', value: '#F8F9FF' },
        { name: 'clinic-dark', value: '#0B1326' },
      ],
    },
  },
  globalTypes: {
    theme: {
      name: 'Theme',
      description: 'Global theme for components (Light / Dark)',
      defaultValue: 'light',
      toolbar: {
        icon: 'circlehollow',
        items: [
          { value: 'light', icon: 'sun', title: 'Light Mode (الوضع الفاتح)' },
          { value: 'dark', icon: 'moon', title: 'Dark Mode (الوضع الداكن)' },
        ],
        dynamicTitle: true,
        showName: true,
      },
    },
  },
  decorators: [
    (Story, context) => {
      const theme = context.globals.theme || 'light';
      const root = document.documentElement;
      
      // ضبط اتجاه RTL والوضع الليلي/النهاري حسب اختيار شريط Storybook
      root.setAttribute('dir', 'rtl');
      root.setAttribute('lang', 'ar');
      
      if (theme === 'dark') {
        root.classList.add('dark');
      } else {
        root.classList.remove('dark');
      }

      // تطبيق إعدادات البراندنج المخصصة بدون فرض الوضع الليلي
      try {
        const cached = localStorage.getItem('myclinic_custom_branding');
        if (cached) {
          applyClinicThemeConfig(JSON.parse(cached), false);
        }
      } catch (e) {}
      
      return Story();
    },
  ],
};

export default preview;
