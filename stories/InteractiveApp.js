import { allScreenRenderers } from './GlobalRouter.js';

/**
 * 📱 Master Interactive App Simulator for Storybook
 * يوفر تجربة سيميلاتور كاملة وتفاعلية 100% لجميع الـ 58 شاشة ومسار
 */
export const createInteractiveApp = ({ initialScreen = 'onboarding' } = {}) => {
    const container = document.createElement('div');
    container.className = 'interactive-app-root flex flex-col items-center justify-center min-h-screen py-4 select-none font-cairo';
    container.id = 'active-mobile-simulator';
    const renderFn = allScreenRenderers[initialScreen] || allScreenRenderers.onboarding || allScreenRenderers.home;
    container.innerHTML = renderFn();
    return container;
};
