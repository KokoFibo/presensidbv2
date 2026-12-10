<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import AuthCard from "./AuthCard.vue";

const recovery = ref(false);
const form = useForm({
    code: "",
    recovery_code: "",
});

function submit() {
    form.post("/two-factor-challenge", {
        onFinish: () => form.reset("code", "recovery_code"),
    });
}
</script>

<template>
    <Head title="Two-Factor Authentication" />
    <AuthCard title="Two-factor authentication" description="Masukkan kode autentikator atau recovery code.">
        <form class="space-y-4" @submit.prevent="submit">
            <input v-if="!recovery" v-model="form.code" inputmode="numeric" autocomplete="one-time-code" placeholder="Kode 6 digit" class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400">
            <input v-else v-model="form.recovery_code" placeholder="Recovery code" class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400">
            <p v-if="form.errors.code || form.errors.recovery_code" class="text-sm text-rose-300">{{ form.errors.code || form.errors.recovery_code }}</p>
            <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-amber-400 px-4 py-2.5 font-semibold text-slate-950 disabled:opacity-60">Verifikasi</button>
            <button type="button" class="w-full text-sm text-amber-300" @click="recovery = !recovery">
                {{ recovery ? "Gunakan kode autentikator" : "Gunakan recovery code" }}
            </button>
        </form>
    </AuthCard>
</template>
