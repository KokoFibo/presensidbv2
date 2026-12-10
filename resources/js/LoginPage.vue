<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import AuthCard from "./AuthCard.vue";

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

function submit() {
    form.post("/login", {
        onFinish: () => form.reset("password"),
    });
}
</script>

<template>
    <Head title="Login" />
    <AuthCard title="Masuk" description="Gunakan akun yang sudah tersinkronisasi.">
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="text-sm text-slate-300" for="email">Email</label>
                <input id="email" v-model="form.email" type="email" autocomplete="username" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required autofocus>
                <p v-if="form.errors.email" class="mt-1 text-sm text-rose-300">{{ form.errors.email }}</p>
            </div>
            <div>
                <label class="text-sm text-slate-300" for="password">Password</label>
                <input id="password" v-model="form.password" type="password" autocomplete="current-password" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
                <p v-if="form.errors.password" class="mt-1 text-sm text-rose-300">{{ form.errors.password }}</p>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-400">
                <input v-model="form.remember" type="checkbox" class="rounded border-white/20 bg-slate-950">
                Ingat perangkat ini
            </label>
            <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-amber-400 px-4 py-2.5 font-semibold text-slate-950 disabled:opacity-60">
                {{ form.processing ? "Memproses..." : "Masuk" }}
            </button>
            <div class="text-center text-sm">
                <Link href="/forgot-password" class="text-amber-300 hover:text-amber-200">Lupa password?</Link>
            </div>
        </form>
    </AuthCard>
</template>
