import "../css/app.css";

import { createInertiaApp } from "@inertiajs/vue3";
import { createApp, h } from "vue";

createInertiaApp({
    title: (title) => title ? `${title} - Presensi User` : "Presensi User",
    resolve: (name) => {
        const pages = import.meta.glob("./*Page.vue", { eager: true });

        return pages[`./${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: "#f59e0b",
    },
});
