import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import plugin from 'tailwindcss/plugin';

// Colours defined as CSS variables can't take an opacity modifier (bg-clinic-primary/10)
// in Tailwind 3 on their own; mix them with transparent so the modifier works.
// Only an explicit modifier (a number) mixes; the plain colour stays exactly as before.
const withOpacity = (value) => ({ opacityValue }) => (
    String(opacityValue) === '0'
        ? 'rgb(255 255 255 / 0)' // gradient fade-out stop, exactly as Tailwind wrote it before
        : opacityValue === undefined || !/^(0?\.\d+|0|1)$/.test(String(opacityValue)) || String(opacityValue) === '1'
        ? value
        : `color-mix(in srgb, ${value} ${Math.round(parseFloat(opacityValue) * 1000) / 10}%, transparent)`
);
const variableColors = (colors) => Object.fromEntries(
    Object.entries(colors).map(([name, value]) => [
        name,
        typeof value === 'string' && value.startsWith('var(')
            ? withOpacity(value)
            : (value && typeof value === 'object' ? variableColors(value) : value),
    ]),
);

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class', // تفعيل الوضع الليلي عبر كلاس .dark على الـ <html>
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './stories/**/*.{js,ts,jsx,tsx,mdx}',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Cairo', ...defaultTheme.fontFamily.sans],
                cairo: ['Cairo', 'sans-serif'],
                'ibm-plex': ['"IBM Plex Sans Arabic"', 'Cairo', 'sans-serif'],
                inter: ['Inter', 'sans-serif'],
            },
            // ربط كلاسات Tailwind بمتغيرات CSS المتغيرة ديناميكياً
            colors: variableColors({
                'clinic-bg':           'var(--clinic-bg)',
                'clinic-bg-subtle':    'var(--clinic-bg-subtle)',
                'clinic-card':         'var(--clinic-card)',
                'clinic-border':       'var(--clinic-border)',
                'clinic-border-subtle':'var(--clinic-border-subtle)',
                // Primary
                'clinic-primary':      'var(--clinic-primary)',
                'clinic-primary-hover':'var(--clinic-primary-hover)',
                'clinic-primary-soft': 'var(--clinic-primary-soft)',
                'clinic-primary-ghost':'var(--clinic-primary-ghost)',
                'clinic-primary-light':'var(--clinic-primary-light)',
                'clinic-primary-ring': 'var(--clinic-primary-ring)',
                // Accent (Teal)
                'clinic-accent':       'var(--clinic-accent)',
                'clinic-accent-hover': 'var(--clinic-accent-hover)',
                'clinic-accent-soft':  'var(--clinic-accent-soft)',
                'clinic-accent-ghost': 'var(--clinic-accent-ghost)',
                // Status
                'clinic-success':      'var(--clinic-success)',
                'clinic-success-light':'var(--clinic-success-light)',
                'clinic-warning':      'var(--clinic-warning)',
                'clinic-warning-light':'var(--clinic-warning-light)',
                'clinic-danger':       'var(--clinic-danger)',
                'clinic-danger-light': 'var(--clinic-danger-light)',
                // Text
                'clinic-text':         'var(--clinic-text)',
                'clinic-muted':        'var(--clinic-muted)',
                'clinic-subtle':       'var(--clinic-subtle)',

                // 🌟 Dlinic Official Design System v1.0 Palette
                dlinic: {
                    primary: {
                        900: '#062B63',
                        800: '#073B7A',
                        700: '#0759A8',
                        600: '#0875D1',
                        500: '#0A8FE8',
                        400: '#38B5F2',
                        100: '#DCEFFF',
                        50:  '#F2F8FF',
                    },
                    teal: {
                        700: '#008A96',
                        600: '#00A6B5',
                        500: '#12C2C9',
                        100: '#DDF8F8',
                        50:  '#F0FCFC',
                    },
                    success: {
                        600: '#16A34A',
                        100: '#DCFCE7',
                        50:  '#F0FDF4',
                    },
                    warning: {
                        600: '#D97706',
                        100: '#FEF3C7',
                        50:  '#FFFBEB',
                    },
                    error: {
                        600: '#DC2626',
                        100: '#FEE2E2',
                        50:  '#FEF2F2',
                    },
                    info: {
                        600: '#0284C7',
                        100: '#E0F2FE',
                        50:  '#F0F9FF',
                    },
                    neutral: {
                        950: '#0B172A',
                        900: '#12233F',
                        800: '#26364D',
                        700: '#475569',
                        600: '#64748B',
                        500: '#94A3B8',
                        400: '#CBD5E1',
                        300: '#E2E8F0',
                        200: '#EAF0F6',
                        100: '#F3F7FA',
                        50:  '#F8FBFD',
                    },
                    bg:           'var(--dlinic-bg)',
                    'bg-subtle':  'var(--dlinic-bg-subtle)',
                    card:         'var(--dlinic-card)',
                    'card-elevated': 'var(--dlinic-card-elevated)',
                    border:       'var(--dlinic-border)',
                    'border-subtle': 'var(--dlinic-border-subtle)',
                    text:         'var(--dlinic-text)',
                    muted:        'var(--dlinic-muted)',
                    subtle:       'var(--dlinic-subtle)',
                },
            }),
            boxShadow: {
                'clinic-card': '0 10px 30px -10px rgba(0, 0, 0, 0.05), 0 4px 6px -4px rgba(0, 0, 0, 0.02)',
                'clinic-elevated': '0 20px 40px -15px rgba(0, 0, 0, 0.1)',
                'dlinic-sm': '0 2px 8px rgba(6, 43, 99, 0.06)',
                'dlinic-md': '0 6px 20px rgba(6, 43, 99, 0.08)',
                'dlinic-lg': '0 12px 32px rgba(6, 43, 99, 0.10)',
                // Tailwind 4 names used across the screens (same values as Tailwind 4).
                '2xs': '0 1px rgb(0 0 0 / 0.05)',
                xs: '0 1px 2px 0 rgb(0 0 0 / 0.05)',
            },
            backdropBlur: {
                xs: '4px',
            },
            scale: {
                85: '.85',
                98: '.98',
            },
            spacing: {
                0.2: '0.05rem',
                4.5: '1.125rem',
                5.5: '1.375rem',
                13: '3.25rem',
                18: '4.5rem',
                26: '6.5rem',
            },
            borderWidth: {
                3: '3px',
            },
            ringWidth: {
                3: '3px',
            },
            keyframes: {
                fadeIn: {
                    from: { opacity: '0' },
                    to: { opacity: '1' },
                },
                'slide-up': {
                    from: { transform: 'translateY(16px)', opacity: '0' },
                    to: { transform: 'translateY(0)', opacity: '1' },
                },
            },
            animation: {
                fadeIn: 'fadeIn .2s ease-out',
                'slide-up': 'slide-up .25s ease-out',
            },
            borderRadius: {
                xs: '0.125rem', // Tailwind 4 name
                'clinic': '1.25rem', // 20px
                'dlinic-xs': '6px',
                'dlinic-sm': '8px',
                'dlinic-md': '12px',
                'dlinic-lg': '16px',
                'dlinic-xl': '20px',
                'dlinic-2xl': '24px',
            }
        },
    },

    plugins: [
        forms,
        // Tailwind 4's outline-hidden (Tailwind 3 calls it outline-none).
        plugin(({ addUtilities }) => {
            addUtilities({
                '.outline-hidden': { outline: '2px solid transparent', 'outline-offset': '2px' },
            });
        }),
    ],
};
