<script setup>
import { Link, router, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

defineProps({
    title: { type: String, required: true },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});
const flash = computed(() => page.props.flash ?? {});

function logout() {
    router.post("/logout");
}
</script>

<template>
    <div class="min-h-screen bg-slate-950">
        <header class="border-b border-white/10 bg-slate-900/90">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 py-4">
                <Link href="/dashboard" class="text-lg font-bold text-amber-400">Presensi User</Link>
                <nav class="flex flex-wrap items-center gap-4 text-sm text-slate-300">
                    <Link href="/dashboard" class="hover:text-white">Dashboard</Link>
                    <Link href="/users" class="hover:text-white">Users</Link>
                    <Link href="/users/import" class="hover:text-white">Import Users</Link>
                    <Link href="/payroll-sources" class="hover:text-white">Sumber Payroll</Link>
                    <Link href="/settings/profile" class="hover:text-white">Settings</Link>
                    <button type="button" class="text-rose-300 hover:text-rose-200" @click="logout">Logout</button>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-7xl space-y-6 px-4 py-8">
            <div>
                <h1 class="text-3xl font-bold text-white">{{ title }}</h1>
                <p class="mt-1 text-sm text-slate-400">{{ user.name }} · {{ user.company_name || "Tanpa company" }}</p>
            </div>

            <div v-if="flash.success" class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-200">
                {{ flash.success }}
            </div>
            <div v-if="flash.error" class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200">
                {{ flash.error }}
            </div>

            <slot />
        </main>
    </div>
</template>
