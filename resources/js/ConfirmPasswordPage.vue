<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import AuthCard from "./AuthCard.vue";

const form = useForm({ password: "" });

function submit() {
    form.post("/user/confirm-password", {
        onFinish: () => form.reset("password"),
    });
}
</script>

<template>
    <Head title="Konfirmasi Password" />
    <AuthCard title="Konfirmasi password" description="Konfirmasi diperlukan untuk melanjutkan.">
        <form class="space-y-4" @submit.prevent="submit">
            <input v-model="form.password" type="password" autocomplete="current-password" class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required autofocus>
            <p v-if="form.errors.password" class="text-sm text-rose-300">{{ form.errors.password }}</p>
            <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-amber-400 px-4 py-2.5 font-semibold text-slate-950 disabled:opacity-60">Konfirmasi</button>
        </form>
    </AuthCard>
</template>
