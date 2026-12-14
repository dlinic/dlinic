import './bootstrap';

import Alpine from 'alpinejs';
import twemoji from '@twemoji/api';

window.Alpine = Alpine;
window.twemoji = twemoji;

Alpine.start();

// app.css keeps icons invisible until the icon font is ready (so a page never shows the icon's
// name, like "person"). The app's own layout marks that; the landing page and the other web
// pages do it here, with a time limit so icons never stay hidden.
(() => {
    const root = document.documentElement;
    const markIconsReady = () => root.classList.add('icons-ready');
    if (!document.fonts || !document.fonts.load) {
        markIconsReady();
        return;
    }
    Promise.race([
        document.fonts.load('1em "Material Symbols Outlined"'),
        new Promise((resolve) => setTimeout(resolve, 1200)),
    ]).finally(markIconsReady);
})();
