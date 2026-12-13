<script setup>
import Tag from "primevue/tag";

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: "" },
});
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-[minmax(0,1.08fr)_minmax(440px,0.92fr)]">
        <aside class="relative hidden overflow-hidden border-r border-white/8 bg-[#0a111a] p-10 lg:flex lg:flex-col lg:justify-between xl:p-14">
            <div class="pointer-events-none absolute -left-32 top-1/4 h-96 w-96 rounded-full bg-amber-400/10 blur-3xl" />
            <div class="pointer-events-none absolute -right-32 bottom-0 h-96 w-96 rounded-full bg-teal-400/10 blur-3xl" />
            <div class="relative">
                <div class="flex items-center gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-300 to-amber-500 text-xl text-slate-950 shadow-xl shadow-amber-500/15">
                        <i class="pi pi-bolt" />
                    </span>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-white">Presensi Database</p>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.24em] text-slate-500">Admin Console</p>
                    </div>
                </div>

                <div class="mt-20 max-w-xl">
                    <Tag value="Integrated workspace" severity="warn" />
                    <h2 class="page-heading mt-6 text-4xl font-bold leading-[1.1] text-white xl:text-5xl">
                        Satu kendali untuk data pengguna dan payroll.
                    </h2>
                    <p class="mt-5 max-w-lg text-base leading-7 text-slate-400">
                        Kelola direktori pengguna, sinkronisasi tenant, dan sumber API payroll dalam pengalaman administrasi yang lebih fokus.
                    </p>
                </div>
            </div>

            <div class="relative grid gap-3 sm:grid-cols-3">
                <div class="rounded-2xl border border-white/8 bg-white/[0.025] p-4 backdrop-blur">
                    <i class="pi pi-users text-amber-300" />
                    <p class="mt-3 text-sm font-semibold text-white">User data</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Terpusat dan mudah difilter.</p>
                </div>
                <div class="rounded-2xl border border-white/8 bg-white/[0.025] p-4 backdrop-blur">
                    <i class="pi pi-database text-teal-300" />
                    <p class="mt-3 text-sm font-semibold text-white">Multi tenant</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Mapping company yang jelas.</p>
                </div>
                <div class="rounded-2xl border border-white/8 bg-white/[0.025] p-4 backdrop-blur">
                    <i class="pi pi-shield text-sky-300" />
                    <p class="mt-3 text-sm font-semibold text-white">Secure access</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Akses administrator terverifikasi.</p>
                </div>
            </div>
        </aside>

        <main class="flex items-center justify-center px-4 py-10 sm:px-8 lg:px-12">
            <div class="w-full max-w-md">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-300 to-amber-500 text-lg text-slate-950">
                        <i class="pi pi-bolt" />
                    </span>
                    <div>
                        <p class="font-bold text-white">Presensi Database</p>
                        <p class="text-[10px] uppercase tracking-[0.2em] text-slate-500">Admin Console</p>
                    </div>
                </div>

                <div class="surface-panel rounded-3xl p-6 sm:p-8">
                    <h1 class="page-heading text-2xl font-bold text-white sm:text-3xl">{{ title }}</h1>
                    <p v-if="description" class="mt-2 text-sm leading-6 text-slate-400">{{ description }}</p>
                    <div class="mt-7">
                        <slot />
                    </div>
                </div>

                <p class="mt-6 text-center text-[11px] text-slate-600">
                    Presensi Database · Akses internal
                </p>
            </div>
        </main>
    </div>
</template>
