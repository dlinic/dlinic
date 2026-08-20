/**
 * ==============================================================================
 * 📱 Mobile Application Base Entry Point
 * ==============================================================================
 *
 * This file serves as the root JavaScript bundle specifically compiled for the
 * mobile client interface. It is deliberately separated from the dashboard bundle
 * (`resources/js/app.js`) to exclude heavy libraries like Alpine.js, keeping the
 * mobile footprint ultra-lightweight and perfectly suited for fast mobile
 * web browsers, embedded WebViews, and NativePHP wrappers.
 */

// Import basic Axios HTTP configuration and Laravel CSRF token bootstrap logic
import '../bootstrap';
import { showToast } from './services/toastManager.js';

// Expose showToast globally for all pages and inline triggers
window.showToast = showToast;
