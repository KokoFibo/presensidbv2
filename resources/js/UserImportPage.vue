<script setup>
import { Head, router, useForm } from "@inertiajs/vue3";
import { reactive } from "vue";
import AppLayout from "./AppLayout.vue";

defineProps({
    admin: { type: Object, required: true },
    duplicates: { type: Array, default: () => [] },
    sources: { type: Array, default: () => [] },
});

const form = useForm({
    file: null,
});
const databaseForm = useForm({});
const selectedUsers = reactive({});
function chooseFile(event) {
    form.file = event.target.files[0] ?? null;
}

function submit() {
    form.post("/users/import", {
        forceFormData: true,
        preserveScroll: true,
    });
}

function importDatabase() {
    if (!window.confirm("Import semua user dari database presensidb? User presensidbv2 saat ini akan diganti.")) {
        return;
    }

    databaseForm.post("/users/import/database", { preserveScroll: true });
}

function deleteSelected(group) {
    const selectedId = selectedUsers[group.key];
    const selectedUser = group.users.find((user) => user.id === selectedId);

    if (!selectedUser) {
        return;
    }

    if (window.confirm(`Hapus ${selectedUser.name} dengan NIP ${group.nip}?`)) {
        router.delete(`/users/${selectedUser.id}`, {
            preserveScroll: true,
            onSuccess: () => delete selectedUsers[group.key],
        });
    }
}
</script>

<template>
    <Head title="Import Users" />
    <AppLayout title="Import Users">
        <form class="max-w-3xl space-y-5 rounded-2xl border border-rose-500/30 bg-slate-900 p-6" @submit.prevent="submit">
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200">
                <p class="font-semibold">Import bersifat full replacement.</p>
                <p class="mt-1 text-rose-200/80">
                    Seluruh user, token, session, passkey, dan password-reset token lama akan dihapus sebelum data SQL dimasukkan.
                </p>
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-300" for="sql-file">File SQL schema lama</label>
                <input
                    id="sql-file"
                    type="file"
                    accept=".sql"
                    class="mt-2 block w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-slate-300"
                    @change="chooseFile"
                >
                <p v-if="form.errors.file" class="mt-2 text-sm text-rose-300">{{ form.errors.file }}</p>
                <p class="mt-2 text-xs text-slate-500">
                    Hanya statement INSERT INTO users yang dibaca. SQL tidak dieksekusi secara langsung.
                </p>
            </div>

            <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-100">
                Setelah import, akun developer dibuat ulang dari environment:
                <strong>{{ admin.email || "ADMIN_EMAIL belum diisi" }}</strong>
                pada db_code <strong>{{ admin.db_code || "ADMIN_DB_CODE belum diisi" }}</strong>.
            </div>

            <button type="submit" :disabled="!form.file || form.processing" class="rounded-lg bg-rose-500 px-5 py-2.5 font-semibold text-white disabled:opacity-50">
                {{ form.processing ? "Mengimpor..." : "Ganti semua user" }}
            </button>
        </form>

        <section class="mt-6 max-w-3xl space-y-4 rounded-2xl border border-sky-500/30 bg-slate-900 p-6">
            <div>
                <h2 class="font-semibold text-white">Import langsung dari database presensidb</h2>
                <p class="mt-1 text-sm text-slate-400">
                    Membaca tabel <span class="font-mono text-sky-300">users</span> sekali untuk semua tenant.
                    Password tidak diubah, role diubah menjadi 1, dan nilai outsource dibalik menjadi 1=OS, 0=Non OS.
                </p>
            </div>
            <div class="grid gap-2 sm:grid-cols-2">
                <article v-for="source in sources" :key="source.db_code" class="rounded-xl border border-white/10 bg-white/5 p-3">
                    <p class="font-mono text-sm font-semibold text-sky-300">{{ source.db_code }}</p>
                    <p class="mt-1 text-xs text-slate-300">{{ source.display_name }}</p>
                    <p class="mt-1 break-all text-[11px] text-slate-500">{{ source.base_url }}</p>
                </article>
            </div>
            <p v-if="Object.keys(databaseForm.errors).length" class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3 text-sm text-rose-200">
                {{ databaseForm.errors.database || Object.values(databaseForm.errors).flat()[0] }}
            </p>
            <button type="button" :disabled="databaseForm.processing" class="rounded-lg bg-sky-500 px-5 py-2.5 font-semibold text-white disabled:opacity-50" @click="importDatabase">
                {{ databaseForm.processing ? "Mengimpor semua user..." : "Import semua dari presensidb" }}
            </button>
        </section>

        <section v-if="duplicates.length" class="overflow-hidden rounded-2xl border border-rose-500/30 bg-slate-900">
            <div class="border-b border-rose-500/30 px-5 py-4">
                <h2 class="font-semibold text-rose-200">Duplikat NIP per db_code</h2>
                <p class="mt-1 text-sm text-slate-400">Import sudah selesai. Hapus salah satu user untuk menyelesaikan duplikat.</p>
            </div>
            <article v-for="group in duplicates" :key="group.key" class="border-b border-white/5 p-4 last:border-b-0">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-white">NIP {{ group.nip }} · {{ group.db_code }}</p>
                        <p class="text-xs text-slate-400">{{ group.total }} user menggunakan NIP ini.</p>
                    </div>
                    <button
                        type="button"
                        :disabled="!selectedUsers[group.key]"
                        class="rounded-lg bg-rose-500 px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40"
                        @click="deleteSelected(group)"
                    >
                        Hapus user terpilih
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-rose-500/10 text-slate-300">
                            <tr>
                                <th class="px-4 py-3">Pilih</th>
                                <th class="px-4 py-3">User ID</th>
                                <th class="px-4 py-3">Nama</th>
                                <th class="px-4 py-3">Email</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <tr v-for="user in group.users" :key="user.id" class="text-slate-300">
                                <td class="px-4 py-3">
                                    <input
                                        v-model="selectedUsers[group.key]"
                                        type="radio"
                                        :name="`duplicate-${group.key}`"
                                        :value="user.id"
                                    >
                                </td>
                                <td class="px-4 py-3">{{ user.id }}</td>
                                <td class="px-4 py-3 font-medium text-white">{{ user.name }}</td>
                                <td class="px-4 py-3">{{ user.email || "-" }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    </AppLayout>
</template>
