<script setup>
import { Head, router } from "@inertiajs/vue3";
import Button from "primevue/button";
import Message from "primevue/message";
import AuthCard from "./AuthCard.vue";

function resend() {
    router.post("/email/verification-notification");
}
</script>

<template>
    <Head title="Verifikasi Email" />
    <AuthCard title="Verifikasi email" description="Buka tautan verifikasi yang sudah dikirim ke email Anda.">
        <div class="space-y-5">
            <Message severity="info" :closable="false">
                Jika email belum diterima, Anda dapat meminta tautan verifikasi baru.
            </Message>
            <Button
                type="button"
                label="Kirim ulang email verifikasi"
                icon="pi pi-envelope"
                class="w-full"
                @click="resend"
            />
        </div>
    </AuthCard>
</template>
