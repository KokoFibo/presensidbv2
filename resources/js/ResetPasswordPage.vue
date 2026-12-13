<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
import Password from "primevue/password";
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
    <AuthCard title="Buat password baru" description="Gunakan password yang kuat dan belum pernah dipakai.">
        <form class="space-y-5" @submit.prevent="submit">
            <input v-model="form.token" type="hidden">

            <label class="block">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Email</span>
                <InputText
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    fluid
                    :invalid="Boolean(form.errors.email)"
                />
                <small v-if="form.errors.email" class="mt-1 block text-rose-300">{{ form.errors.email }}</small>
            </label>

            <label class="block">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Password baru</span>
                <Password
                    id="password"
                    v-model="form.password"
                    autocomplete="new-password"
                    toggle-mask
                    required
                    fluid
                    :invalid="Boolean(form.errors.password)"
                />
                <small v-if="form.errors.password" class="mt-1 block text-rose-300">{{ form.errors.password }}</small>
            </label>

            <label class="block">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Konfirmasi password</span>
                <Password
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    autocomplete="new-password"
                    toggle-mask
                    required
                    fluid
                    :feedback="false"
                />
            </label>

            <Button
                type="submit"
                label="Simpan password"
                icon="pi pi-check"
                :loading="form.processing"
                :disabled="form.processing"
                class="w-full"
            />
        </form>
    </AuthCard>
</template>
