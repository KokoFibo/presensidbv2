<script setup>
import { Head, router, useForm } from "@inertiajs/vue3";
import { reactive } from "vue";
import AppLayout from "./AppLayout.vue";

defineProps({
    sources: { type: Array, default: () => [] },
});

const form = useForm({
    payroll_company_code: "",
    display_name: "",
    base_url: "",
    is_active: true,
});
const editing = reactive({});

function resetForm() {
    form.reset();
    form.clearErrors();
    delete form.id;
    form.is_active = true;
}

function submit() {
    if (form.id) {
        form.put(`/payroll-sources/${form.id}`, {
            preserveScroll: true,
            onSuccess: resetForm,
        });
        return;
    }

    form.post("/payroll-sources", {
        preserveScroll: true,
        onSuccess: resetForm,
    });
}

function edit(source) {
    form.clearErrors();
    Object.assign(form, {
        id: source.id,
        payroll_company_code: source.payroll_company_code,
        display_name: source.display_name,
        base_url: source.base_url,
        is_active: source.is_active,
    });
}

function remove(source) {
    if (! window.confirm(`Hapus mapping ${source.payroll_company_code}?`)) {
        return;
    }

    router.delete(`/payroll-sources/${source.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Sumber Payroll" />
    <AppLayout title="Sumber API Payroll">
        <form class="grid gap-4 rounded-2xl border border-white/10 bg-slate-900 p-5 md:grid-cols-2" @submit.prevent="submit">
            <div>
                <label class="text-sm font-semibold text-slate-300" for="payroll-company-code">PAYROLL_COMPANY_CODE</label>
                <input
                    id="payroll-company-code"
                    v-model="form.payroll_company_code"
                    class="mt-2 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400"
                    placeholder="factory"
                >
                <p v-if="form.errors.payroll_company_code" class="mt-1 text-sm text-rose-300">{{ form.errors.payroll_company_code }}</p>
            </div>
            <div>
                <label class="text-sm font-semibold text-slate-300" for="source-name">Nama sumber</label>
                <input
                    id="source-name"
                    v-model="form.display_name"
                    class="mt-2 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400"
                    placeholder="Factory"
                >
                <p v-if="form.errors.display_name" class="mt-1 text-sm text-rose-300">{{ form.errors.display_name }}</p>
            </div>
            <div class="md:col-span-2">
                <label class="text-sm font-semibold text-slate-300" for="source-url">URL API payroll</label>
                <input
                    id="source-url"
                    v-model="form.base_url"
                    type="url"
                    class="mt-2 w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-white outline-none focus:border-amber-400"
                    placeholder="http://127.0.0.1:8000"
                >
                <p v-if="form.errors.base_url" class="mt-1 text-sm text-rose-300">{{ form.errors.base_url }}</p>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input v-model="form.is_active" type="checkbox">
                Mapping aktif
            </label>
            <p v-if="form.errors.is_active" class="text-sm text-rose-300">{{ form.errors.is_active }}</p>
            <div class="flex flex-wrap gap-2 md:col-span-2">
                <button type="submit" :disabled="form.processing" class="rounded-lg bg-amber-400 px-5 py-2 font-semibold text-slate-950 disabled:opacity-50">
                    {{ form.processing ? "Menyimpan..." : (form.id ? "Simpan perubahan" : "Tambah mapping") }}
                </button>
                <button v-if="form.id" type="button" class="rounded-lg border border-white/10 px-4 py-2 text-slate-300" @click="resetForm">
                    Batal edit
                </button>
            </div>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-white/10 bg-slate-900">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-white/5 text-slate-400">
                    <tr>
                        <th class="px-4 py-3">DB code</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">URL API</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <tr v-for="source in sources" :key="source.id" class="text-slate-300">
                        <td class="px-4 py-3 font-mono text-amber-300">{{ source.payroll_company_code }}</td>
                        <td class="px-4 py-3 font-medium text-white">{{ source.display_name }}</td>
                        <td class="max-w-md break-all px-4 py-3">{{ source.base_url }}</td>
                        <td class="px-4 py-3">{{ source.user_count }}</td>
                        <td class="px-4 py-3">
                            <span :class="source.is_active ? 'text-emerald-300' : 'text-rose-300'">
                                {{ source.is_active ? "Aktif" : "Nonaktif" }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="rounded bg-amber-400/15 px-3 py-1.5 text-amber-200" @click="edit(source)">Edit</button>
                                <button type="button" class="rounded bg-rose-500/15 px-3 py-1.5 text-rose-200" @click="remove(source)">Hapus</button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="sources.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada mapping sumber payroll.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-if="form.errors.source" class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200">
            {{ form.errors.source }}
        </p>
    </AppLayout>
</template>
