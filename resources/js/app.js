import "../css/app.css";

import { createInertiaApp } from "@inertiajs/vue3";
import { createApp, h } from "vue";
import { installPrimeVue } from "./primevue";

createInertiaApp({
    title: (title) => title ? `${title} - Presensi Database` : "Presensi Database",
    resolve: (name) => {
        const pages = import.meta.glob("./*Page.vue", { eager: true });

        return pages[`./${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        app.use(plugin);
        installPrimeVue(app);
        app.mount(el);
    },
    progress: {
        color: "#f59e0b",
    },
});
