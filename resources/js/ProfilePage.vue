<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Password from "primevue/password";
import Tab from "primevue/tab";
import TabList from "primevue/tablist";
import TabPanel from "primevue/tabpanel";
import TabPanels from "primevue/tabpanels";
import Tabs from "primevue/tabs";
import Tag from "primevue/tag";
import { useConfirm } from "primevue/useconfirm";
import { ref } from "vue";
import AppLayout from "./AppLayout.vue";

const props = defineProps({
    profile: { type: Object, required: true },
});

const confirm = useConfirm();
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
    confirm.require({
        header: "Hapus akun permanen",
        message: "Akun dan seluruh token API akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.",
        icon: "pi pi-exclamation-triangle",
        rejectProps: {
            label: "Batal",
            severity: "secondary",
            outlined: true,
        },
        acceptProps: {
            label: "Hapus akun",
            severity: "danger",
        },
        accept: () => deleteForm.delete("/settings/profile", {
            onFinish: () => deleteForm.reset("current_password"),
        }),
    });
}
</script>

<template>
    <Head title="Settings" />
    <AppLayout title="Settings">
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px] xl:items-start">
            <section class="surface-panel rounded-2xl p-5 sm:p-6">
                <div>
                    <h2 class="text-lg font-semibold text-white">Pengaturan akun</h2>
                    <p class="mt-1 text-sm text-slate-500">Kelola identitas dan kredensial akun administrator.</p>
                </div>

                <Tabs v-model:value="tab" class="mt-5">
                    <TabList>
                        <Tab value="profile">
                            <i class="pi pi-user mr-2" />
                            Profil
                        </Tab>
                        <Tab value="password">
                            <i class="pi pi-lock mr-2" />
                            Password
                        </Tab>
                    </TabList>
                    <TabPanels>
                        <TabPanel value="profile">
                            <form class="max-w-2xl space-y-5 pt-2" @submit.prevent="updateProfile">
                                <label class="block">
                                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Nama lengkap</span>
                                    <InputText
                                        id="name"
                                        v-model="profileForm.name"
                                        required
                                        fluid
                                        :invalid="Boolean(profileForm.errors.name)"
                                    >
                                        <template #prefix>
                                            <i class="pi pi-user text-slate-500" />
                                        </template>
                                    </InputText>
                                    <small v-if="profileForm.errors.name" class="mt-1 block text-rose-300">{{ profileForm.errors.name }}</small>
                                </label>
                                <label class="block">
                                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Email</span>
                                    <InputText
                                        id="profile-email"
                                        v-model="profileForm.email"
                                        type="email"
                                        required
                                        fluid
                                        :invalid="Boolean(profileForm.errors.email)"
                                    >
                                        <template #prefix>
                                            <i class="pi pi-envelope text-slate-500" />
                                        </template>
                                    </InputText>
                                    <small v-if="profileForm.errors.email" class="mt-1 block text-rose-300">{{ profileForm.errors.email }}</small>
                                </label>
                                <Button
                                    type="submit"
                                    label="Simpan profil"
                                    icon="pi pi-check"
                                    :loading="profileForm.processing"
                                    :disabled="profileForm.processing"
                                />
                            </form>
                        </TabPanel>

                        <TabPanel value="password">
                            <form class="max-w-2xl space-y-5 pt-2" @submit.prevent="updatePassword">
                                <label class="block">
                                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Password saat ini</span>
                                    <Password
                                        id="current_password"
                                        v-model="passwordForm.current_password"
                                        autocomplete="current-password"
                                        toggle-mask
                                        required
                                        fluid
                                        :invalid="Boolean(passwordForm.errors.current_password)"
                                    />
                                    <small v-if="passwordForm.errors.current_password" class="mt-1 block text-rose-300">
                                        {{ passwordForm.errors.current_password }}
                                    </small>
                                </label>
                                <label class="block">
                                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Password baru</span>
                                    <Password
                                        id="new_password"
                                        v-model="passwordForm.password"
                                        autocomplete="new-password"
                                        toggle-mask
                                        required
                                        fluid
                                        :invalid="Boolean(passwordForm.errors.password)"
                                    />
                                    <small v-if="passwordForm.errors.password" class="mt-1 block text-rose-300">{{ passwordForm.errors.password }}</small>
                                </label>
                                <label class="block">
                                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Konfirmasi password baru</span>
                                    <Password
                                        id="password_confirmation"
                                        v-model="passwordForm.password_confirmation"
                                        autocomplete="new-password"
                                        toggle-mask
                                        required
                                        fluid
                                    />
                                </label>
                                <Button
                                    type="submit"
                                    label="Perbarui password"
                                    icon="pi pi-shield"
                                    :loading="passwordForm.processing"
                                    :disabled="passwordForm.processing"
                                />
                            </form>
                        </TabPanel>
                    </TabPanels>
                </Tabs>
            </section>

            <aside class="space-y-5">
                <div class="surface-panel rounded-2xl p-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-400/10 text-amber-300">
                            <i class="pi pi-shield" />
                        </span>
                        <div>
                            <p class="font-semibold text-white">Keamanan akun</p>
                            <p class="text-xs text-slate-500">Pastikan kredensial tetap aman.</p>
                        </div>
                    </div>
                    <div class="mt-4 space-y-3 text-sm text-slate-400">
                        <div class="flex gap-2">
                            <i class="pi pi-check-circle mt-0.5 text-xs text-emerald-300" />
                            <span>Gunakan password unik untuk akun administrator.</span>
                        </div>
                        <div class="flex gap-2">
                            <i class="pi pi-check-circle mt-0.5 text-xs text-emerald-300" />
                            <span>Perbarui password secara berkala.</span>
                        </div>
                    </div>
                </div>

                <form class="rounded-2xl border border-rose-400/15 bg-rose-400/[0.035] p-5" @submit.prevent="deleteAccount">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-semibold text-rose-200">Hapus akun</h2>
                        <Tag value="Permanen" severity="danger" />
                    </div>
                    <p class="mt-2 text-sm leading-6 text-rose-200/60">
                        Tindakan ini permanen dan mencabut seluruh token API.
                    </p>
                    <Password
                        v-model="deleteForm.current_password"
                        placeholder="Konfirmasi password saat ini"
                        autocomplete="current-password"
                        toggle-mask
                        required
                        fluid
                        class="mt-4"
                        :invalid="Boolean(deleteForm.errors.current_password)"
                    />
                    <small v-if="deleteForm.errors.current_password" class="mt-1 block text-rose-300">
                        {{ deleteForm.errors.current_password }}
                    </small>
                    <Button
                        type="submit"
                        label="Hapus akun permanen"
                        icon="pi pi-trash"
                        severity="danger"
                        outlined
                        :loading="deleteForm.processing"
                        :disabled="deleteForm.processing"
                        class="mt-3 w-full"
                    />
                </form>
            </aside>
        </div>
    </AppLayout>
</template>
