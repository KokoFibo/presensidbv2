<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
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
        <form class="space-y-5" @submit.prevent="submit">
            <InputText
                v-if="!recovery"
                v-model="form.code"
                inputmode="numeric"
                autocomplete="one-time-code"
                placeholder="Kode 6 digit"
                autofocus
                fluid
                :invalid="Boolean(form.errors.code || form.errors.recovery_code)"
            />
            <InputText
                v-else
                v-model="form.recovery_code"
                placeholder="Recovery code"
                autofocus
                fluid
                :invalid="Boolean(form.errors.code || form.errors.recovery_code)"
            />
            <small v-if="form.errors.code || form.errors.recovery_code" class="block text-rose-300">
                {{ form.errors.code || form.errors.recovery_code }}
            </small>
            <Button
                type="submit"
                label="Verifikasi"
                icon="pi pi-check"
                :loading="form.processing"
                :disabled="form.processing"
                class="w-full"
            />
            <Button
                type="button"
                :label="recovery ? 'Gunakan kode autentikator' : 'Gunakan recovery code'"
                icon="pi pi-refresh"
                severity="secondary"
                text
                class="w-full"
                @click="recovery = !recovery"
            />
        </form>
    </AuthCard>
</template>
