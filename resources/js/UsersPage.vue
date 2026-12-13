<script setup>
import { Head, router } from "@inertiajs/vue3";
import { reactive } from "vue";
import AppLayout from "./AppLayout.vue";

const props = defineProps({
    users: { type: Object, required: true },
    companies: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
});

const filters = reactive({
    search: props.filters.search || "",
    company: props.filters.company || "",
    incomplete: Boolean(props.filters.incomplete),
});

function applyFilters() {
    router.get("/users", filters, {
        preserveState: true,
        replace: true,
    });
}

function removeUser(user) {
    if (window.confirm(`Hapus user ${user.name}?`)) {
        router.delete(`/users/${user.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Users" />
    <AppLayout title="Users">
        <form class="grid gap-3 rounded-2xl border border-white/10 bg-slate-900 p-4 md:grid-cols-[1fr_220px_auto_auto]" @submit.prevent="applyFilters">
            <input v-model="filters.search" type="search" placeholder="Cari nama, email, atau NIP" class="rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400">
            <select v-model="filters.company" class="rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400">
                <option value="">Semua company</option>
                <option v-for="company in companies" :key="company" :value="company">{{ company }}</option>
            </select>
            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input v-model="filters.incomplete" type="checkbox">
                Profil belum lengkap
            </label>
            <button type="submit" class="rounded-lg bg-amber-400 px-4 py-2 font-semibold text-slate-950">Filter</button>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-white/10 bg-slate-900">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-white/5 text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">NIP</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Company</th>
                        <th class="px-4 py-3">DB Code</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Outsource</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <tr v-for="user in users.data" :key="user.id" class="text-slate-300">
                        <td class="px-4 py-3 font-medium text-white">{{ user.name }}</td>
                        <td class="px-4 py-3">{{ user.nip }}</td>
                        <td class="px-4 py-3">{{ user.email || "-" }}</td>
                        <td class="px-4 py-3">{{ user.company_name || "-" }}</td>
                        <td class="px-4 py-3">{{ user.db_code }}</td>
                        <td class="px-4 py-3">{{ user.role }}</td>
                        <td class="px-4 py-3">{{ Number(user.outsource) === 1 ? "OS" : "Non OS" }}</td>
                        <td class="px-4 py-3">
                            <button type="button" class="rounded bg-rose-500/20 px-3 py-1.5 text-rose-200 hover:bg-rose-500/30" @click="removeUser(user)">Hapus</button>
                        </td>
                    </tr>
                    <tr v-if="users.data.length === 0">
                        <td colspan="8" class="px-4 py-8 text-center text-slate-500">Tidak ada user ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-400">Menampilkan {{ users.from || 0 }}–{{ users.to || 0 }} dari {{ users.total }}</p>
            <nav class="flex flex-wrap gap-1">
                <button
                    v-for="link in users.links"
                    :key="link.label"
                    type="button"
                    :disabled="!link.url"
                    class="rounded border border-white/10 px-3 py-1.5 text-sm text-slate-300 disabled:opacity-40"
                    :class="{ 'bg-amber-400 text-slate-950': link.active }"
                    @click="link.url && router.get(link.url, {}, { preserveState: true, preserveScroll: true })"
                >
                    {{ link.label.replace('&laquo;', '‹').replace('&raquo;', '›') }}
                </button>
            </nav>
        </div>
    </AppLayout>
</template>
