<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import AuthCard from "./AuthCard.vue";

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: "" },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: "",
    password_confirmation: "",
});

function submit() {
    form.post("/reset-password", {
        onFinish: () => form.reset("password", "password_confirmation"),
    });
}
</script>

<template>
    <Head title="Reset Password" />
    <AuthCard title="Reset password" description="Gunakan password baru yang kuat.">
        <form class="space-y-4" @submit.prevent="submit">
            <input v-model="form.token" type="hidden">
            <div>
                <label class="text-sm text-slate-300" for="email">Email</label>
                <input id="email" v-model="form.email" type="email" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
                <p v-if="form.errors.email" class="mt-1 text-sm text-rose-300">{{ form.errors.email }}</p>
            </div>
            <div>
                <label class="text-sm text-slate-300" for="password">Password baru</label>
                <input id="password" v-model="form.password" type="password" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
                <p v-if="form.errors.password" class="mt-1 text-sm text-rose-300">{{ form.errors.password }}</p>
            </div>
            <div>
                <label class="text-sm text-slate-300" for="password_confirmation">Konfirmasi password</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
            </div>
            <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-amber-400 px-4 py-2.5 font-semibold text-slate-950 disabled:opacity-60">
                Simpan password
            </button>
        </form>
    </AuthCard>
</template>
