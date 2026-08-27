import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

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
                sans: ['var(--clinic-font-family)', 'Cairo', ...defaultTheme.fontFamily.sans],
                cairo: ['var(--clinic-font-family)', 'Cairo', 'sans-serif'],
                heading: ['var(--clinic-font-heading)', 'var(--clinic-font-family)', 'Cairo', 'sans-serif'],
                body: ['var(--clinic-font-body)', 'var(--clinic-font-family)', 'Cairo', 'sans-serif'],
                tajawal: ['Tajawal', 'sans-serif'],
                almarai: ['Almarai', 'sans-serif'],
                alexandria: ['Alexandria', 'sans-serif'],
                readex: ['Readex Pro', 'sans-serif'],
                ibm: ['IBM Plex Sans Arabic', 'sans-serif'],
            },
            fontSize: {
                '2xs': ['var(--clinic-font-2xs)', { lineHeight: 'var(--clinic-leading-tight, 1.25)' }],
                'xs': ['var(--clinic-font-xs)', { lineHeight: 'var(--clinic-leading-normal, 1.5)' }],
                '11px': ['var(--clinic-font-11px)', { lineHeight: 'var(--clinic-leading-normal, 1.5)' }],
                'sm': ['var(--clinic-font-sm)', { lineHeight: 'var(--clinic-leading-normal, 1.5)' }],
                'md': ['var(--clinic-font-md)', { lineHeight: 'var(--clinic-leading-normal, 1.5)' }],
                'base': ['var(--clinic-font-base)', { lineHeight: 'var(--clinic-leading-relaxed, 1.75)' }],
                'lg': ['var(--clinic-font-lg)', { lineHeight: 'var(--clinic-leading-tight, 1.25)' }],
                'xl': ['var(--clinic-font-xl)', { lineHeight: 'var(--clinic-leading-tight, 1.25)' }],
                '2xl': ['var(--clinic-font-2xl)', { lineHeight: 'var(--clinic-leading-tight, 1.25)' }],
                '3xl': ['var(--clinic-font-3xl)', { lineHeight: 'var(--clinic-leading-tight, 1.25)' }],
            },
            // ربط كلاسات Tailwind بمتغيرات CSS المتغيرة ديناميكياً
            colors: {
                'clinic-bg':           'var(--clinic-bg)',
                'clinic-bg-subtle':    'var(--clinic-bg-subtle)',
                'clinic-card':         'var(--clinic-card)',
                'clinic-border':       'rgb(var(--clinic-border) / <alpha-value>)',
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
                'clinic-info':         'var(--clinic-info)',
                'clinic-info-light':   'var(--clinic-info-light)',
                // Text
                'clinic-text':         'var(--clinic-text)',
                'clinic-muted':        'var(--clinic-muted)',
                'clinic-subtle':       'var(--clinic-subtle)',
            },
            boxShadow: {
                'clinic-card': '0 10px 30px -10px rgba(0, 0, 0, 0.05), 0 4px 6px -4px rgba(0, 0, 0, 0.02)',
                'clinic-elevated': '0 20px 40px -15px rgba(0, 0, 0, 0.1)',
            },
            borderRadius: {
                'clinic': 'var(--clinic-radius-xl, 1.25rem)', // 20px
                'clinic-sm': 'var(--clinic-radius-sm, 0.5rem)',
                'clinic-md': 'var(--clinic-radius-md, 0.75rem)',
                'clinic-lg': 'var(--clinic-radius-lg, 1rem)',
                'clinic-xl': 'var(--clinic-radius-xl, 1.25rem)',
                'clinic-2xl': 'var(--clinic-radius-2xl, 1.5rem)',
            }
        },
    },

    plugins: [forms],
};
