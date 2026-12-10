<script setup>
import { Head, router } from "@inertiajs/vue3";
import AuthCard from "./AuthCard.vue";

function resend() {
    router.post("/email/verification-notification");
}
</script>

<template>
    <Head title="Verifikasi Email" />
    <AuthCard title="Verifikasi email" description="Buka tautan verifikasi yang dikirim ke email Anda.">
        <button type="button" class="w-full rounded-lg bg-amber-400 px-4 py-2.5 font-semibold text-slate-950" @click="resend">
            Kirim ulang email verifikasi
        </button>
    </AuthCard>
</template>
