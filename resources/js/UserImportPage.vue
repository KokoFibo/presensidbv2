<script setup>
import { Head, router, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import FileUpload from "primevue/fileupload";
import Message from "primevue/message";
import RadioButton from "primevue/radiobutton";
import Tag from "primevue/tag";
import { useConfirm } from "primevue/useconfirm";
import { reactive } from "vue";
import AppLayout from "./AppLayout.vue";

defineProps({
    admin: { type: Object, required: true },
    duplicates: { type: Array, default: () => [] },
    sources: { type: Array, default: () => [] },
});

const confirm = useConfirm();
const form = useForm({
    file: null,
});
const databaseForm = useForm({});
const selectedUsers = reactive({});

function chooseFile(event) {
    form.file = event.files[0] ?? null;
}

function submit() {
    confirm.require({
        header: "Ganti seluruh data pengguna",
        message: "File SQL akan menggantikan seluruh user, token, session, dan kredensial lama. Pastikan Anda sudah memiliki backup.",
        icon: "pi pi-exclamation-triangle",
        rejectProps: {
            label: "Batal",
            severity: "secondary",
            outlined: true,
        },
        acceptProps: {
            label: "Impor dan ganti",
            severity: "danger",
        },
        accept: () => form.post("/users/import", {
            forceFormData: true,
            preserveScroll: true,
        }),
    });
}

function importDatabase() {
    confirm.require({
        header: "Import dari database presensidb",
        message: "Semua user aktif di aplikasi ini akan diganti dengan data dari database presensidb. Lanjutkan?",
        icon: "pi pi-database",
        rejectProps: {
            label: "Batal",
            severity: "secondary",
            outlined: true,
        },
        acceptProps: {
            label: "Mulai import",
            severity: "danger",
        },
        accept: () => databaseForm.post("/users/import/database", { preserveScroll: true }),
    });
}

function deleteSelected(group) {
    const selectedId = selectedUsers[group.key];
    const selectedUser = group.users.find((user) => user.id === selectedId);

    if (!selectedUser) {
        return;
    }

    confirm.require({
        header: "Hapus data duplikat",
        message: `Hapus ${selectedUser.name} dengan NIP ${group.nip}? Tindakan ini tidak dapat dibatalkan.`,
        icon: "pi pi-trash",
        rejectProps: {
            label: "Batal",
            severity: "secondary",
            outlined: true,
        },
        acceptProps: {
            label: "Hapus pengguna",
            severity: "danger",
        },
        accept: () => router.delete(`/users/${selectedUser.id}`, {
            preserveScroll: true,
            onSuccess: () => delete selectedUsers[group.key],
        }),
    });
}
</script>

<template>
    <Head title="Import Users" />
    <AppLayout title="Import Users">
        <div class="grid gap-5 xl:grid-cols-2">
            <form class="surface-panel flex flex-col rounded-2xl p-5 sm:p-6" @submit.prevent="submit">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-400/10 text-rose-300">
                                <i class="pi pi-file-import" />
                            </span>
                            <h2 class="font-semibold text-white">Import dari file SQL</h2>
                        </div>
                        <p class="mt-3 text-sm leading-6 text-slate-400">
                            Gunakan file schema lama. Sistem hanya membaca statement <span class="font-mono text-xs text-amber-300">INSERT INTO users</span>.
                        </p>
                    </div>
                    <Tag value="Full replacement" severity="danger" />
                </div>

                <Message severity="warn" :closable="false" class="mt-5">
                    Seluruh user, token, session, passkey, dan password-reset token lama akan dihapus sebelum data baru dimasukkan.
                </Message>

                <div class="mt-5 flex-1 rounded-xl border border-dashed border-white/12 bg-white/[0.02] p-4">
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">File SQL schema lama</label>
                    <FileUpload
                        mode="basic"
                        accept=".sql"
                        :auto="false"
                        choose-label="Pilih file SQL"
                        choose-icon="pi pi-upload"
                        @select="chooseFile"
                    />
                    <div v-if="form.file" class="mt-3 flex items-center gap-2 text-sm text-emerald-300">
                        <i class="pi pi-check-circle" />
                        <span class="truncate">{{ form.file.name }}</span>
                    </div>
                    <p v-else class="mt-3 text-xs text-slate-500">Belum ada file yang dipilih.</p>
                    <Message v-if="form.errors.file" severity="error" :closable="false" class="mt-3">
                        {{ form.errors.file }}
                    </Message>
                </div>

                <Message severity="info" :closable="false" class="mt-4">
                    Setelah import, akun developer dibuat ulang dari environment:
                    <strong class="ml-1">{{ admin.email || "ADMIN_EMAIL belum diisi" }}</strong>
                    pada db_code
                    <strong class="ml-1">{{ admin.db_code || "ADMIN_DB_CODE belum diisi" }}</strong>.
                </Message>

                <Button
                    type="submit"
                    :label="form.processing ? 'Mengimpor...' : 'Ganti semua user'"
                    icon="pi pi-replay"
                    severity="danger"
                    :loading="form.processing"
                    :disabled="!form.file || form.processing"
                    class="mt-5 w-full sm:w-auto"
                />
            </form>

            <section class="surface-panel flex flex-col rounded-2xl p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-400/10 text-sky-300">
                                <i class="pi pi-database" />
                            </span>
                            <h2 class="font-semibold text-white">Database presensidb</h2>
                        </div>
                        <p class="mt-3 text-sm leading-6 text-slate-400">
                            Membaca tabel <span class="font-mono text-xs text-sky-300">users</span> sekali untuk semua tenant.
                        </p>
                    </div>
                    <Tag :value="`${sources.length} tenant`" severity="info" />
                </div>

                <Message severity="info" :closable="false" class="mt-5">
                    Password tidak diubah, role menjadi 1, dan nilai outsource dibalik menjadi 1=OS, 0=Non OS.
                </Message>

                <div class="mt-5 grid flex-1 gap-2 sm:grid-cols-2">
                    <article
                        v-for="source in sources"
                        :key="source.db_code"
                        class="rounded-xl border border-white/8 bg-white/[0.025] p-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-mono text-sm font-semibold text-sky-300">{{ source.db_code }}</p>
                            <i class="pi pi-server text-xs text-slate-600" />
                        </div>
                        <p class="mt-1 text-xs font-medium text-slate-300">{{ source.display_name }}</p>
                        <p class="mt-1 break-all text-[10px] leading-4 text-slate-600">{{ source.base_url }}</p>
                    </article>
                    <div v-if="!sources.length" class="col-span-full flex items-center justify-center rounded-xl border border-dashed border-white/10 py-8 text-sm text-slate-500">
                        Belum ada sumber database terkonfigurasi.
                    </div>
                </div>

                <Message
                    v-if="Object.keys(databaseForm.errors).length"
                    severity="error"
                    :closable="false"
                    class="mt-4"
                >
                    {{ databaseForm.errors.database || Object.values(databaseForm.errors).flat()[0] }}
                </Message>

                <Button
                    type="button"
                    :label="databaseForm.processing ? 'Mengimpor semua user...' : 'Import semua dari presensidb'"
                    icon="pi pi-cloud-download"
                    severity="info"
                    :loading="databaseForm.processing"
                    :disabled="databaseForm.processing"
                    class="mt-5 w-full sm:w-auto"
                    @click="importDatabase"
                />
            </section>
        </div>

        <section v-if="duplicates.length" class="surface-panel overflow-hidden rounded-2xl">
            <div class="flex flex-col gap-2 border-b border-rose-400/15 bg-rose-400/[0.04] px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="font-semibold text-rose-200">Duplikat NIP</h2>
                        <Tag :value="`${duplicates.length} grup`" severity="danger" />
                    </div>
                    <p class="mt-1 text-sm text-slate-400">Import selesai. Pilih satu user dari setiap grup untuk dihapus.</p>
                </div>
                <i class="pi pi-exclamation-triangle text-xl text-rose-300" />
            </div>

            <article v-for="group in duplicates" :key="group.key" class="border-b border-white/6 p-4 last:border-b-0 sm:p-5">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-semibold text-white">NIP {{ group.nip }}</p>
                        <div class="mt-1 flex items-center gap-2">
                            <Tag :value="group.db_code" severity="secondary" />
                            <span class="text-xs text-slate-500">{{ group.total }} user menggunakan NIP ini</span>
                        </div>
                    </div>
                    <Button
                        label="Hapus user terpilih"
                        icon="pi pi-trash"
                        severity="danger"
                        outlined
                        size="small"
                        :disabled="!selectedUsers[group.key]"
                        @click="deleteSelected(group)"
                    />
                </div>

                <div class="overflow-hidden rounded-xl border border-white/8">
                    <DataTable :value="group.users" data-key="id" scrollable>
                        <Column header="Pilih" style="width: 5rem">
                            <template #body="{ data }">
                                <RadioButton
                                    v-model="selectedUsers[group.key]"
                                    :name="`duplicate-${group.key}`"
                                    :value="data.id"
                                />
                            </template>
                        </Column>
                        <Column header="User ID" style="min-width: 12rem">
                            <template #body="{ data }">
                                <span class="font-mono text-xs text-slate-500">{{ data.id }}</span>
                            </template>
                        </Column>
                        <Column header="Nama" style="min-width: 12rem">
                            <template #body="{ data }">
                                <span class="font-medium text-white">{{ data.name }}</span>
                            </template>
                        </Column>
                        <Column header="Email" style="min-width: 14rem">
                            <template #body="{ data }">
                                <span class="text-slate-300">{{ data.email || "-" }}</span>
                            </template>
                        </Column>
                    </DataTable>
                </div>
            </article>
        </section>
    </AppLayout>
</template>
