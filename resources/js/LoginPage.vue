<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import Checkbox from "primevue/checkbox";
import InputText from "primevue/inputtext";
import Password from "primevue/password";
import AuthCard from "./AuthCard.vue";

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

function submit() {
    form.post("/login", {
        onFinish: () => form.reset("password"),
    });
}
</script>

<template>
    <Head title="Login" />
    <AuthCard title="Selamat datang kembali" description="Masuk menggunakan akun yang sudah tersinkronisasi.">
        <form class="space-y-5" @submit.prevent="submit">
            <label class="block">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Email</span>
                <InputText
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="username"
                    placeholder="nama@company.com"
                    required
                    autofocus
                    fluid
                    :invalid="Boolean(form.errors.email)"
                />
                <small v-if="form.errors.email" class="mt-1 block text-rose-300">{{ form.errors.email }}</small>
            </label>

            <label class="block">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Password</span>
                <Password
                    id="password"
                    v-model="form.password"
                    autocomplete="current-password"
                    placeholder="Masukkan password"
                    toggle-mask
                    required
                    fluid
                    :feedback="false"
                    :invalid="Boolean(form.errors.password)"
                />
                <small v-if="form.errors.password" class="mt-1 block text-rose-300">{{ form.errors.password }}</small>
            </label>

            <div class="flex items-center justify-between gap-3">
                <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-slate-400">
                    <Checkbox v-model="form.remember" binary input-id="remember" />
                    Ingat perangkat ini
                </label>
                <Link href="/forgot-password" class="text-sm font-medium text-amber-300 transition hover:text-amber-200">
                    Lupa password?
                </Link>
            </div>

            <Button
                type="submit"
                :label="form.processing ? 'Memproses...' : 'Masuk ke dashboard'"
                icon="pi pi-arrow-right"
                icon-pos="right"
                :loading="form.processing"
                :disabled="form.processing"
                class="w-full"
            />
        </form>
    </AuthCard>
</template>
