import { definePreset } from "@primeuix/themes";
import Aura from "@primeuix/themes/aura";
import PrimeVue from "primevue/config";
import ConfirmationService from "primevue/confirmationservice";
import ToastService from "primevue/toastservice";

const AppPreset = definePreset(Aura, {
    semantic: {
        primary: {
            50: "#fff9e8",
            100: "#fff0c2",
            200: "#ffe08a",
            300: "#f9cb51",
            400: "#f3b93d",
            500: "#e7a328",
            600: "#c98218",
            700: "#a26114",
            800: "#7e4817",
            900: "#653b18",
            950: "#3a2008",
        },
        colorScheme: {
            dark: {
                surface: {
                    0: "#ffffff",
                    50: "#f8fafc",
                    100: "#edf2f7",
                    200: "#d3dde8",
                    300: "#a8b5c5",
                    400: "#78879a",
                    500: "#536276",
                    600: "#384659",
                    700: "#263342",
                    800: "#151f2c",
                    900: "#0d151f",
                    950: "#080e16",
                },
            },
        },
    },
});

export function installPrimeVue(app) {
    app.use(PrimeVue, {
        ripple: true,
        theme: {
            preset: AppPreset,
            options: {
                darkModeSelector: ".app-dark",
                cssLayer: {
                    name: "primevue",
                    order: "theme, base, primevue",
                },
            },
        },
    });
    app.use(ToastService);
    app.use(ConfirmationService);
}
