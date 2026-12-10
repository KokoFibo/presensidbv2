<script setup>
import { Head } from "@inertiajs/vue3";
import AppLayout from "./AppLayout.vue";

defineProps({
    stats: { type: Object, required: true },
    recentUsers: { type: Array, default: () => [] },
});

</script>

<template>
    <Head title="Dashboard" />
    <AppLayout title="Dashboard">
        <div class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-2xl border border-white/10 bg-slate-900 p-5">
                <p class="text-sm text-slate-400">Total user</p>
                <p class="mt-2 text-3xl font-bold text-white">{{ stats.total_users }}</p>
            </article>
            <article class="rounded-2xl border border-white/10 bg-slate-900 p-5">
                <p class="text-sm text-slate-400">Company</p>
                <p class="mt-2 text-3xl font-bold text-white">{{ stats.companies }}</p>
            </article>
            <article class="rounded-2xl border border-white/10 bg-slate-900 p-5">
                <p class="text-sm text-slate-400">Profil belum lengkap</p>
                <p class="mt-2 text-3xl font-bold text-white">{{ stats.incomplete_profiles }}</p>
            </article>
        </div>

        <section class="overflow-hidden rounded-2xl border border-white/10 bg-slate-900">
            <div class="border-b border-white/10 px-5 py-4">
                <h2 class="font-semibold text-white">User terbaru</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-white/5 text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Company</th>
                            <th class="px-5 py-3">DB code</th>
                            <th class="px-5 py-3">Role</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <tr v-for="user in recentUsers" :key="user.id" class="text-slate-300">
                            <td class="px-5 py-3 font-medium text-white">{{ user.name }}</td>
                            <td class="px-5 py-3">{{ user.email || "-" }}</td>
                            <td class="px-5 py-3">{{ user.company_name || "-" }}</td>
                            <td class="px-5 py-3">{{ user.db_code }}</td>
                            <td class="px-5 py-3">{{ user.role }}</td>
                        </tr>
                        <tr v-if="recentUsers.length === 0">
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada user.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppLayout>
</template>
