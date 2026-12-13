<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import Avatar from "primevue/avatar";
import Button from "primevue/button";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import Tag from "primevue/tag";
import AppLayout from "./AppLayout.vue";

defineProps({
    stats: { type: Object, required: true },
    recentUsers: { type: Array, default: () => [] },
});

const statCards = [
    {
        key: "total_users",
        label: "Total pengguna",
        description: "Akun tersinkronisasi",
        icon: "pi pi-users",
        tone: "amber",
    },
    {
        key: "companies",
        label: "Company aktif",
        description: "Entitas terhubung",
        icon: "pi pi-building",
        tone: "teal",
    },
    {
        key: "incomplete_profiles",
        label: "Perlu perhatian",
        description: "Profil belum lengkap",
        icon: "pi pi-exclamation-circle",
        tone: "rose",
    },
];

function initials(name) {
    return String(name || "User")
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join("")
        .toUpperCase();
}
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout title="Dashboard">
        <section class="surface-panel relative overflow-hidden rounded-3xl px-6 py-7 sm:px-8 lg:px-10 lg:py-9">
            <div class="pointer-events-none absolute -right-24 -top-28 h-72 w-72 rounded-full bg-amber-400/10 blur-3xl" />
            <div class="pointer-events-none absolute bottom-0 right-1/4 h-32 w-32 rounded-full bg-teal-400/10 blur-3xl" />
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <Tag value="Ringkasan operasional" severity="warn" class="mb-4" />
                    <h2 class="page-heading text-2xl font-bold leading-tight text-white sm:text-3xl">
                        Kelola pengguna dan integrasi dalam satu ruang kerja.
                    </h2>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-slate-400">
                        Pantau kondisi data pengguna, lengkapi profil yang tertunda, dan pastikan seluruh sumber payroll tetap terhubung.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button label="Kelola users" icon="pi pi-users" @click="router.visit('/users')" />
                    <Button label="Import data" icon="pi pi-file-import" severity="secondary" outlined @click="router.visit('/users/import')" />
                </div>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-3">
            <article
                v-for="card in statCards"
                :key="card.key"
                class="surface-panel group rounded-2xl p-5 transition duration-200 hover:-translate-y-0.5"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ card.label }}</p>
                        <p class="mt-3 text-3xl font-bold tracking-tight text-white">{{ stats[card.key] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ card.description }}</p>
                    </div>
                    <span
                        class="flex h-11 w-11 items-center justify-center rounded-xl"
                        :class="{
                            'bg-amber-400/12 text-amber-300': card.tone === 'amber',
                            'bg-teal-400/12 text-teal-300': card.tone === 'teal',
                            'bg-rose-400/12 text-rose-300': card.tone === 'rose',
                        }"
                    >
                        <i :class="card.icon" class="text-lg" />
                    </span>
                </div>
            </article>
        </section>

        <section class="surface-panel overflow-hidden rounded-2xl">
            <div class="flex flex-col gap-3 border-b border-white/8 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="font-semibold text-white">Pengguna terbaru</h2>
                        <Tag :value="`${recentUsers.length} data`" severity="secondary" />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Pembaruan akun paling akhir di workspace.</p>
                </div>
                <Link href="/users" class="inline-flex items-center gap-2 text-sm font-semibold text-amber-300 transition hover:text-amber-200">
                    Lihat semua
                    <i class="pi pi-arrow-right text-xs" />
                </Link>
            </div>

            <DataTable :value="recentUsers" data-key="id" scrollable>
                <Column header="Pengguna">
                    <template #body="{ data }">
                        <div class="flex items-center gap-3">
                            <Avatar :label="initials(data.name)" shape="circle" class="!bg-white/5 !text-xs !font-bold !text-slate-300" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-white">{{ data.name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ data.email || "Email belum tersedia" }}</p>
                            </div>
                        </div>
                    </template>
                </Column>
                <Column header="Company">
                    <template #body="{ data }">
                        <span class="text-slate-300">{{ data.company_name || "-" }}</span>
                    </template>
                </Column>
                <Column header="DB code">
                    <template #body="{ data }">
                        <Tag :value="data.db_code" severity="secondary" />
                    </template>
                </Column>
                <Column header="Role">
                    <template #body="{ data }">
                        <span class="text-slate-300">{{ data.role }}</span>
                    </template>
                </Column>
                <template #empty>
                    <div class="flex flex-col items-center px-6 py-12 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/5 text-slate-500">
                            <i class="pi pi-users text-xl" />
                        </span>
                        <p class="mt-3 text-sm font-medium text-slate-300">Belum ada pengguna</p>
                        <p class="mt-1 text-xs text-slate-500">Data pengguna akan muncul setelah proses import.</p>
                    </div>
                </template>
            </DataTable>
        </section>
    </AppLayout>
</template>
