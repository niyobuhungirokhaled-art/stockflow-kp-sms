import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const host = window.location.hostname || '127.0.0.1';

export const echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY || '038d73c31ef4f2027dbb41f90d272054',
    wsHost: import.meta.env.VITE_REVERB_HOST || host,
    wsPort: import.meta.env.VITE_REVERB_PORT || 8085,
    wssPort: import.meta.env.VITE_REVERB_PORT || 8085,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME || 'http') === 'https',
    enabledTransports: ['ws', 'wss'],
});

export default echo;
