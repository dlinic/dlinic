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
                sans: ['Cairo', ...defaultTheme.fontFamily.sans],
                cairo: ['Cairo', 'sans-serif'],
            },
            // ربط كلاسات Tailwind بمتغيرات CSS المتغيرة ديناميكياً
            colors: {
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
            },
            boxShadow: {
                'clinic-card': '0 10px 30px -10px rgba(0, 0, 0, 0.05), 0 4px 6px -4px rgba(0, 0, 0, 0.02)',
                'clinic-elevated': '0 20px 40px -15px rgba(0, 0, 0, 0.1)',
            },
            borderRadius: {
                'clinic': '1.25rem', // 20px
            }
        },
    },

    plugins: [forms],
};
