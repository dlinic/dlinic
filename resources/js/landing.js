// The public landing page: Alpine and the icon-font gate only. No live connection (Echo /
// pusher) and no axios: visitors there are not signed in and nothing on the page uses them.
import Alpine from 'alpinejs';
import './form-validity.js';
import twemoji from '@twemoji/api';

window.Alpine = Alpine;
window.twemoji = twemoji;

Alpine.start();

// Same as app.js: icons stay invisible until the icon font is ready, with a time limit.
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
