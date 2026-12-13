<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import Password from "primevue/password";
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
    <AuthCard title="Konfirmasi password" description="Masukkan password akun untuk melanjutkan ke area aman.">
        <form class="space-y-5" @submit.prevent="submit">
            <Password
                v-model="form.password"
                autocomplete="current-password"
                placeholder="Password saat ini"
                toggle-mask
                required
                autofocus
                fluid
                :feedback="false"
                :invalid="Boolean(form.errors.password)"
            />
            <small v-if="form.errors.password" class="block text-rose-300">{{ form.errors.password }}</small>
            <Button
                type="submit"
                label="Konfirmasi"
                icon="pi pi-lock-open"
                :loading="form.processing"
                :disabled="form.processing"
                class="w-full"
            />
        </form>
    </AuthCard>
</template>
