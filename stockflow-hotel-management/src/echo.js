import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.Pusher = Pusher;

const reverbHost = import.meta.env.VITE_REVERB_HOST || "169.58.74.71";
const reverbPort = Number(import.meta.env.VITE_REVERB_PORT || 1520);
const reverbScheme = import.meta.env.VITE_REVERB_SCHEME || "http";

const echo = new Echo({
    broadcaster: "reverb",
    key: import.meta.env.VITE_REVERB_APP_KEY || "038d73c31ef4f2027dbb41f90d272054",
    wsHost: reverbHost,
    wsPort: reverbPort,
    wssPort: reverbPort,
    forceTLS: reverbScheme === 'https',
    enabledTransports: ["ws", "wss"],
});

export default echo;

