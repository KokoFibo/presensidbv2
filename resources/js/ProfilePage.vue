<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import AppLayout from "./AppLayout.vue";

const props = defineProps({
    profile: { type: Object, required: true },
});

const tab = ref("profile");
const profileForm = useForm({
    name: props.profile.name,
    email: props.profile.email,
});
const passwordForm = useForm({
    current_password: "",
    password: "",
    password_confirmation: "",
});
const deleteForm = useForm({
    current_password: "",
});

function updateProfile() {
    profileForm.patch("/settings/profile", { preserveScroll: true });
}

function updatePassword() {
    passwordForm.put("/settings/password", {
        preserveScroll: true,
        onFinish: () => passwordForm.reset(),
    });
}

function deleteAccount() {
    if (window.confirm("Hapus akun ini secara permanen?")) {
        deleteForm.delete("/settings/profile", {
            onFinish: () => deleteForm.reset("current_password"),
        });
    }
}
</script>

<template>
    <Head title="Settings" />
    <AppLayout title="Settings">
        <div class="flex gap-2">
            <button type="button" class="rounded-lg px-4 py-2 text-sm" :class="tab === 'profile' ? 'bg-amber-400 text-slate-950' : 'bg-slate-900 text-slate-300'" @click="tab = 'profile'">Profil</button>
            <button type="button" class="rounded-lg px-4 py-2 text-sm" :class="tab === 'password' ? 'bg-amber-400 text-slate-950' : 'bg-slate-900 text-slate-300'" @click="tab = 'password'">Password</button>
        </div>

        <form v-if="tab === 'profile'" class="max-w-2xl space-y-4 rounded-2xl border border-white/10 bg-slate-900 p-5" @submit.prevent="updateProfile">
            <div>
                <label class="text-sm text-slate-300" for="name">Nama</label>
                <input id="name" v-model="profileForm.name" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
                <p v-if="profileForm.errors.name" class="mt-1 text-sm text-rose-300">{{ profileForm.errors.name }}</p>
            </div>
            <div>
                <label class="text-sm text-slate-300" for="profile-email">Email</label>
                <input id="profile-email" v-model="profileForm.email" type="email" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
                <p v-if="profileForm.errors.email" class="mt-1 text-sm text-rose-300">{{ profileForm.errors.email }}</p>
            </div>
            <button type="submit" :disabled="profileForm.processing" class="rounded-lg bg-amber-400 px-4 py-2 font-semibold text-slate-950 disabled:opacity-60">Simpan profil</button>
        </form>

        <form v-else class="max-w-2xl space-y-4 rounded-2xl border border-white/10 bg-slate-900 p-5" @submit.prevent="updatePassword">
            <div>
                <label class="text-sm text-slate-300" for="current_password">Password saat ini</label>
                <input id="current_password" v-model="passwordForm.current_password" type="password" autocomplete="current-password" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
                <p v-if="passwordForm.errors.current_password" class="mt-1 text-sm text-rose-300">{{ passwordForm.errors.current_password }}</p>
            </div>
            <div>
                <label class="text-sm text-slate-300" for="new_password">Password baru</label>
                <input id="new_password" v-model="passwordForm.password" type="password" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
                <p v-if="passwordForm.errors.password" class="mt-1 text-sm text-rose-300">{{ passwordForm.errors.password }}</p>
            </div>
            <div>
                <label class="text-sm text-slate-300" for="password_confirmation">Konfirmasi password baru</label>
                <input id="password_confirmation" v-model="passwordForm.password_confirmation" type="password" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400" required>
            </div>
            <button type="submit" :disabled="passwordForm.processing" class="rounded-lg bg-amber-400 px-4 py-2 font-semibold text-slate-950 disabled:opacity-60">Perbarui password</button>
        </form>

        <form class="max-w-2xl space-y-4 rounded-2xl border border-rose-500/30 bg-rose-500/5 p-5" @submit.prevent="deleteAccount">
            <div>
                <h2 class="font-semibold text-rose-200">Hapus akun</h2>
                <p class="mt-1 text-sm text-rose-200/70">Tindakan ini permanen dan mencabut seluruh token API.</p>
            </div>
            <input v-model="deleteForm.current_password" type="password" autocomplete="current-password" placeholder="Konfirmasi password saat ini" class="w-full rounded-lg border border-rose-500/30 bg-slate-950 px-3 py-2 text-white outline-none focus:border-rose-400" required>
            <p v-if="deleteForm.errors.current_password" class="text-sm text-rose-300">{{ deleteForm.errors.current_password }}</p>
            <button type="submit" :disabled="deleteForm.processing" class="rounded-lg bg-rose-500 px-4 py-2 font-semibold text-white disabled:opacity-60">Hapus akun permanen</button>
        </form>
    </AppLayout>
</template>
