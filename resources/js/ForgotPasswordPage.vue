<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import AuthCard from "./AuthCard.vue";

const form = useForm({ email: "" });

function submit() {
    form.post("/forgot-password");
}
</script>

<template>
    <Head title="Lupa Password" />
    <AuthCard title="Lupa password" description="Kami akan mengirim tautan reset jika email terdaftar.">
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="text-sm text-slate-300" for="email">Email</label>
                <input id="email" v-model="form.email" type="email" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required autofocus>
                <p v-if="form.errors.email" class="mt-1 text-sm text-rose-300">{{ form.errors.email }}</p>
            </div>
            <p v-if="form.recentlySuccessful" class="text-sm text-emerald-300">Permintaan diproses. Periksa email Anda.</p>
            <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-amber-400 px-4 py-2.5 font-semibold text-slate-950 disabled:opacity-60">
                Kirim tautan reset
            </button>
            <div class="text-center text-sm">
                <Link href="/login" class="text-amber-300 hover:text-amber-200">Kembali ke login</Link>
            </div>
        </form>
    </AuthCard>
</template>
