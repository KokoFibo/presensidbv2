<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import AuthCard from "./AuthCard.vue";

const form = useForm({ email: "" });

function submit() {
    form.post("/forgot-password");
}
</script>

<template>
    <Head title="Lupa Password" />
    <AuthCard title="Lupa password" description="Masukkan email akun. Kami akan mengirim tautan reset jika email terdaftar.">
        <form class="space-y-5" @submit.prevent="submit">
            <label class="block">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Email</span>
                <InputText
                    id="email"
                    v-model="form.email"
                    type="email"
                    placeholder="nama@company.com"
                    required
                    autofocus
                    fluid
                    :invalid="Boolean(form.errors.email)"
                />
                <small v-if="form.errors.email" class="mt-1 block text-rose-300">{{ form.errors.email }}</small>
            </label>

            <Message v-if="form.recentlySuccessful" severity="success" :closable="false">
                Permintaan diproses. Periksa email Anda.
            </Message>

            <Button
                type="submit"
                label="Kirim tautan reset"
                icon="pi pi-send"
                :loading="form.processing"
                :disabled="form.processing"
                class="w-full"
            />

            <div class="text-center">
                <Link href="/login" class="inline-flex items-center gap-2 text-sm font-medium text-slate-400 transition hover:text-white">
                    <i class="pi pi-arrow-left text-xs" />
                    Kembali ke login
                </Link>
            </div>
        </form>
    </AuthCard>
</template>
