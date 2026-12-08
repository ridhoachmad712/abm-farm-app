import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { autoAnimatePlugin } from '@formkit/auto-animate/vue';
import AppLayout from './Layouts/AppLayout.vue';

const appName = 'ABM Farm';

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        const page = pages[`./Pages/${name}.vue`];
        if (!page) {
            throw new Error(`Halaman tidak ditemukan: ${name}`);
        }
        // Semua halaman memakai layout aplikasi, kecuali yang menetapkan sendiri.
        // layout: null (mis. login) berarti tanpa layout, jadi hanya undefined yang diisi.
        if (page.default.layout === undefined) {
            page.default.layout = AppLayout;
        }
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(autoAnimatePlugin)
            .mount(el);
    },
    progress: {
        color: '#d97706',
        delay: 150,
    },
});

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
