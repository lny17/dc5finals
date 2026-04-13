import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import axios from 'axios';

// Configure axios
window.axios = axios;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.withCredentials = true;

const setCsrfToken = (token) => {
    if (!token) {
        return;
    }

    let tokenMeta = document.querySelector('meta[name="csrf-token"]');

    if (!tokenMeta) {
        tokenMeta = document.createElement('meta');
        tokenMeta.setAttribute('name', 'csrf-token');
        document.head.appendChild(tokenMeta);
    }

    tokenMeta.setAttribute('content', token);
    axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
};

setCsrfToken(document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'));

// Add request interceptor to ensure token is always present
axios.interceptors.request.use(config => {
    const freshToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (freshToken) {
        config.headers['X-CSRF-TOKEN'] = freshToken;
    }
    return config;
}, error => {
    return Promise.reject(error);
});

router.on('success', (event) => {
    setCsrfToken(event.detail.page.props.csrf_token);
});

const appName = import.meta.env.VITE_APP_NAME || 'Quiz System';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#3b82f6',
    },
});
