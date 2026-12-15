import Echo from "laravel-echo";
import Pusher from "pusher-js";
import axios from 'axios';

window.Pusher = Pusher;
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const getCsrfToken = () => {
    return document.head.querySelector('meta[name="csrf-token"]')?.content
        || (window.Laravel && window.Laravel.csrfToken)
        || '';
};

const token = getCsrfToken();
const getAccessToken = () => localStorage.getItem("myclinic_auth_token") || localStorage.getItem("sanctum_token") || "";
const getClinicId = () => localStorage.getItem("myclinic_clinic_id") || "";
if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
}

try {
    const reverbKey = import.meta.env.VITE_REVERB_APP_KEY || 'my_clinic_key';
    const wsHost = window.location.hostname;
    const wsPort = Number(import.meta.env.VITE_REVERB_PORT || 8080);
    const isHttps = window.location.protocol === 'https:';
    const authEndpoint = (window.Laravel && window.Laravel.authEndpoint)
        ? window.Laravel.authEndpoint
        : '/broadcasting/auth';

    if (reverbKey) {
        window.Echo = new Echo({
            broadcaster: 'reverb',
            key: reverbKey,
            wsHost: wsHost,
            wsPort: wsPort,
            wssPort: wsPort,
            forceTLS: isHttps,
            enabledTransports: ['ws', 'wss'],
            authEndpoint: authEndpoint,
            auth: {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                                ...(getAccessToken() ? { Authorization: `Bearer ${getAccessToken()}` } : {}),
                                ...(getClinicId() ? { "X-Clinic-ID": getClinicId() } : {}),
                }
            },
            authorizer: (channel, options) => {
                return {
                    authorize: (socketId, callback) => {
                        const csrf = getCsrfToken();
                        axios.post(authEndpoint, {
                            socket_id: socketId,
                            channel_name: channel.name
                        }, {
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                                ...(getAccessToken() ? { Authorization: `Bearer ${getAccessToken()}` } : {}),
                                ...(getClinicId() ? { "X-Clinic-ID": getClinicId() } : {}),
                            }
                        })
                        .then(response => {
                            console.log('[Echo] Channel auth SUCCESS:', channel.name);
                            callback(null, response.data);
                        })
                        .catch(error => {
                            console.error('[Echo] Channel auth FAILED for ' + channel.name + ':', error);
                            callback(error);
                        });
                    }
                };
            }
        });

        window.__echoReady = true;
        window.dispatchEvent(new CustomEvent('echo:ready', { detail: { echo: window.Echo } }));

        // Graceful reconnect throttling for local development when Reverb is not running
        if (window.Echo.connector && window.Echo.connector.pusher && window.Echo.connector.pusher.connection) {
            let consecutiveFailures = 0;
            const pusher = window.Echo.connector.pusher;
            window.Echo.connector.pusher.connection.bind('error', (err) => {
                consecutiveFailures++;
                // Only in local development: on a real phone a few network errors (a tunnel, a lift)
                // must not switch live updates off for the rest of the session.
                if (import.meta.env.DEV && consecutiveFailures >= 3) {
                    console.info('[Echo] Reverb WebSocket unreachable locally. Pausing reconnection attempts to keep simulator smooth.');
                    try {
                        window.Echo.connector.pusher.disconnect();
                    } catch (_) {}
                }
            });
            // Back online: reconnect right away instead of waiting for the next retry.
            window.addEventListener('online', () => {
                try {
                    const state = pusher.connection.state;
                    if (state !== 'connected' && state !== 'connecting') {
                        consecutiveFailures = 0;
                        pusher.connect();
                    }
                } catch (_) {}
            });
            window.Echo.connector.pusher.connection.bind('connected', () => {
                consecutiveFailures = 0;
                console.log('[Echo] Reverb WebSockets connected on', wsHost + ':' + wsPort);
            });
        }
    }
} catch (e) {
    console.error('[Echo] Initialization error:', e);
}
