import { configureEcho } from '@laravel/echo-vue';

const pusherCluster = import.meta.env.VITE_PUSHER_APP_CLUSTER;

configureEcho({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: pusherCluster,
    forceTLS: true,
    wsHost: `ws-${pusherCluster}.pusher.com`,
    wsPort: 80,
    wssPort: 443,
    enabledTransports: ['ws', 'wss'],
});