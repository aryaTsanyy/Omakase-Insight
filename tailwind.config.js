import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Design tokens follow the Figma file "Omakase Redesign" (page Design System → Foundations).
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/View/Components/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                // color/bg/*
                page: '#F7F5F0',
                surface: '#F5F1EB',
                sunken: '#EEE8E1',
                inverse: '#431D0D',
                // color/text/*
                ink: {
                    DEFAULT: '#431D0D',
                    secondary: '#5C5552',
                    disabled: '#B89C86',
                    inverse: '#F5F1EB',
                },
                // color/border/*
                line: {
                    DEFAULT: '#DED2C7',
                    strong: '#431D0D',
                },
                // color/action/* (primary bg = secondary border = espresso)
                espresso: '#431D0D',
                // color/seat/*
                seat: {
                    available: '#431D0D',
                    selected: '#2B231F',
                    occupied: '#DED2C7',
                    'occupied-text': '#B89C86',
                },
                // color/status/*
                success: '#22C55E',
                warning: '#92400E',
                danger: '#A63A2B',
                // Footer (dark surface on the homepage)
                roast: {
                    DEFAULT: '#2E1309',
                    text: '#EEE8E1',
                    muted: '#DED2C7',
                },
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Funnel Display"', ...defaultTheme.fontFamily.sans],
                serif: ['"Instrument Serif"', ...defaultTheme.fontFamily.serif],
            },
            fontSize: {
                hero: ['120px', { lineHeight: '0.95' }],
                h1: ['48px', { lineHeight: '1.1' }],
                h2: ['36px', { lineHeight: '1.15' }],
                h3: ['26px', { lineHeight: '1.3' }],
                title: ['24px', { lineHeight: '1.3' }],
                label: ['12px', { lineHeight: '1.4', letterSpacing: '0.24px' }],
                caption: ['12px', { lineHeight: '1.4' }],
                overline: ['10px', { lineHeight: '1.4', letterSpacing: '1.2px' }],
            },
            boxShadow: {
                glass: '0px 8px 24px 0px rgba(43, 36, 31, 0.08)',
                'glass-lg': '0px 8px 24px 0px rgba(43, 36, 31, 0.12)',
            },
            // Easing bersama untuk panel, dialog, dan banner admin (masuk halus, tanpa pantulan).
            transitionTimingFunction: {
                DEFAULT: 'var(--motion-ease, cubic-bezier(0.4, 0, 0.2, 1))',
                soft: 'cubic-bezier(0.22, 1, 0.36, 1)',
            },
            transitionDuration: {
                DEFAULT: 'var(--motion-duration, 150ms)',
            },
            dropShadow: {
                navbar: '0px 25px 25px rgba(0, 0, 0, 0.25)',
            },
        },
    },

    plugins: [forms],
};
