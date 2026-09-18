import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import axios from 'axios';

window.Pusher = Pusher;
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
}

try {
    const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;
    const wsHost = import.meta.env.VITE_REVERB_HOST || window.location.hostname;
    const wsPort = import.meta.env.VITE_REVERB_PORT ?? 80;
    const wssPort = import.meta.env.VITE_REVERB_PORT ?? 443;
    const isHttps = (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https';

    if (reverbKey) {
        window.Echo = new Echo({
            broadcaster: 'reverb',
            key: reverbKey,
            wsHost: wsHost,
            wsPort: wsPort,
            wssPort: wssPort,
            forceTLS: isHttps,
            enabledTransports: ['ws', 'wss'],
        });
    }
} catch (e) {
    console.warn('Laravel Echo initialization failed or skipped:', e);
}

