<script setup>
import { Link, router, usePage } from "@inertiajs/vue3";
import Avatar from "primevue/avatar";
import Button from "primevue/button";
import ConfirmDialog from "primevue/confirmdialog";
import Drawer from "primevue/drawer";
import Message from "primevue/message";
import Toast from "primevue/toast";
import { useConfirm } from "primevue/useconfirm";
import { computed, ref } from "vue";

defineProps({
    title: { type: String, required: true },
});

const page = usePage();
const confirm = useConfirm();
const mobileNavOpen = ref(false);
const user = computed(() => page.props.auth?.user ?? {});
const flash = computed(() => page.props.flash ?? {});
const currentUrl = computed(() => page.url.split("?")[0]);

const navigation = [
    {
        label: "Dashboard",
        href: "/dashboard",
        icon: "pi pi-home",
    },
    {
        label: "Users",
        href: "/users",
        icon: "pi pi-users",
    },
    {
        label: "Import Users",
        href: "/users/import",
        icon: "pi pi-file-import",
    },
    {
        label: "Sumber Payroll",
        href: "/payroll-sources",
        icon: "pi pi-database",
    },
    {
        label: "Settings",
        href: "/settings/profile",
        icon: "pi pi-cog",
    },
];

const userInitials = computed(() => {
    const name = String(user.value.name || "User").trim();

    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join("")
        .toUpperCase();
});

function isActive(href) {
    if (href === "/dashboard") {
        return currentUrl.value === href;
    }

    if (href === "/users") {
        return currentUrl.value === href || currentUrl.value.startsWith("/users/") && currentUrl.value !== "/users/import";
    }

    return currentUrl.value === href || currentUrl.value.startsWith(`${href}/`);
}

function closeMobileNav() {
    mobileNavOpen.value = false;
}

function requestLogout() {
    confirm.require({
        header: "Keluar dari aplikasi",
        message: "Sesi Anda akan diakhiri. Lanjutkan keluar?",
        icon: "pi pi-sign-out",
        rejectProps: {
            label: "Tetap di sini",
            severity: "secondary",
            outlined: true,
        },
        acceptProps: {
            label: "Keluar",
            severity: "danger",
        },
        accept: () => router.post("/logout"),
    });
}
</script>

<template>
    <div class="min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col border-r border-white/8 bg-[#0a111a]/95 px-4 py-5 backdrop-blur-xl lg:flex">
            <Link href="/dashboard" class="flex items-center gap-3 px-2">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-300 to-amber-500 text-lg text-slate-950 shadow-lg shadow-amber-500/15">
                    <i class="pi pi-bolt" />
                </span>
                <span>
                    <span class="block text-base font-bold tracking-tight text-white">Presensi Database</span>
                    <span class="block text-[11px] font-medium uppercase tracking-[0.22em] text-slate-500">Admin Console</span>
                </span>
            </Link>

            <div class="mt-8 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-600">Workspace</div>
            <nav class="mt-3 space-y-1">
                <Link
                    v-for="item in navigation"
                    :key="item.href"
                    :href="item.href"
                    class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                    :class="isActive(item.href)
                        ? 'bg-amber-400/12 text-amber-200 ring-1 ring-inset ring-amber-300/15'
                        : 'text-slate-400 hover:bg-white/5 hover:text-white'"
                >
                    <i :class="item.icon" class="w-4 text-center text-[15px]" />
                    <span>{{ item.label }}</span>
                    <i v-if="isActive(item.href)" class="pi pi-circle-fill ml-auto text-[6px] text-amber-300" />
                </Link>
            </nav>

            <div class="mt-auto">
                <div class="surface-subtle rounded-2xl p-3">
                    <div class="flex items-center gap-3">
                        <Avatar :label="userInitials" shape="circle" class="!bg-amber-400/15 !text-amber-200" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-white">{{ user.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ user.company_name || "Tanpa company" }}</p>
                        </div>
                    </div>
                    <Button
                        label="Keluar"
                        icon="pi pi-sign-out"
                        severity="secondary"
                        text
                        size="small"
                        class="mt-3 w-full !justify-start !px-2 !text-slate-400 hover:!text-rose-300"
                        @click="requestLogout"
                    />
                </div>
                <p class="px-3 pt-4 text-[10px] uppercase tracking-[0.18em] text-slate-700">Presensi Database · v2</p>
            </div>
        </aside>

        <Drawer
            v-model:visible="mobileNavOpen"
            position="left"
            :show-close-icon="false"
            :pt="{ root: { class: '!w-[19rem] !max-w-[88vw]' } }"
        >
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between">
                    <Link href="/dashboard" class="flex items-center gap-3" @click="closeMobileNav">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400 text-slate-950">
                            <i class="pi pi-bolt" />
                        </span>
                        <span>
                            <span class="block font-bold text-white">Presensi Database</span>
                            <span class="block text-[10px] uppercase tracking-[0.2em] text-slate-500">Admin Console</span>
                        </span>
                    </Link>
                    <Button icon="pi pi-times" severity="secondary" text rounded aria-label="Tutup menu" @click="closeMobileNav" />
                </div>

                <nav class="mt-8 space-y-1">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium"
                        :class="isActive(item.href) ? 'bg-amber-400/12 text-amber-200' : 'text-slate-400 hover:bg-white/5 hover:text-white'"
                        @click="closeMobileNav"
                    >
                        <i :class="item.icon" class="w-4 text-center" />
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="mt-auto border-t border-white/8 pt-4">
                    <div class="mb-3 flex items-center gap-3 px-2">
                        <Avatar :label="userInitials" shape="circle" class="!bg-amber-400/15 !text-amber-200" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-white">{{ user.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ user.company_name || "Tanpa company" }}</p>
                        </div>
                    </div>
                    <Button label="Keluar" icon="pi pi-sign-out" severity="danger" outlined class="w-full" @click="requestLogout" />
                </div>
            </div>
        </Drawer>

        <div class="lg:pl-72">
            <header class="sticky top-0 z-30 border-b border-white/8 bg-[#080e16]/88 backdrop-blur-xl">
                <div class="mx-auto flex h-[76px] max-w-[1500px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <Button icon="pi pi-bars" severity="secondary" outlined rounded class="lg:hidden" aria-label="Buka menu" @click="mobileNavOpen = true" />
                        <div class="min-w-0">
                            <p class="mb-0.5 hidden text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-600 sm:block">Management workspace</p>
                            <h1 class="page-heading truncate text-xl font-bold text-white sm:text-2xl">{{ title }}</h1>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <div class="hidden items-center gap-2 rounded-full border border-white/8 bg-white/[0.025] px-3 py-2 text-xs text-slate-400 md:flex">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 shadow-[0_0_10px_rgba(52,211,153,0.8)]" />
                            Sistem aktif
                        </div>
                        <div class="flex items-center gap-3 rounded-full border border-white/8 bg-white/[0.025] py-1 pl-1 pr-3">
                            <Avatar :label="userInitials" shape="circle" size="normal" class="!bg-gradient-to-br !from-amber-300 !to-amber-500 !font-bold !text-slate-950" />
                            <div class="hidden leading-tight sm:block">
                                <p class="max-w-36 truncate text-xs font-semibold text-white">{{ user.name }}</p>
                                <p class="max-w-36 truncate text-[10px] text-slate-500">{{ user.email || user.company_name }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto max-w-[1500px] space-y-6 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <Message v-if="flash.success" severity="success" :closable="false">
                    {{ flash.success }}
                </Message>
                <Message v-if="flash.error" severity="error" :closable="false">
                    {{ flash.error }}
                </Message>

                <slot />

                <footer class="flex flex-col gap-1 border-t border-white/5 pt-5 text-[11px] text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                    <span>Presensi Database</span>
                    <span>Data operasional pengguna dan integrasi payroll</span>
                </footer>
            </main>
        </div>

        <Toast position="top-right" />
        <ConfirmDialog />
    </div>
</template>
