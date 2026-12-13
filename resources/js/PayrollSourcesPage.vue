<script setup>
import { Head, router, useForm } from "@inertiajs/vue3";
import Button from "primevue/button";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Tag from "primevue/tag";
import ToggleSwitch from "primevue/toggleswitch";
import { useConfirm } from "primevue/useconfirm";
import { reactive } from "vue";
import AppLayout from "./AppLayout.vue";

defineProps({
    sources: { type: Array, default: () => [] },
});

const confirm = useConfirm();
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
    confirm.require({
        header: "Hapus mapping payroll",
        message: `Hapus mapping ${source.payroll_company_code}? Pastikan mapping tidak sedang dipakai user.`,
        icon: "pi pi-trash",
        rejectProps: {
            label: "Batal",
            severity: "secondary",
            outlined: true,
        },
        acceptProps: {
            label: "Hapus mapping",
            severity: "danger",
        },
        accept: () => router.delete(`/payroll-sources/${source.id}`, {
            preserveScroll: true,
        }),
    });
}
</script>

<template>
    <Head title="Sumber Payroll" />
    <AppLayout title="Sumber API Payroll">
        <section class="surface-panel rounded-2xl p-5 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-semibold text-white">{{ form.id ? "Edit mapping" : "Tambah mapping" }}</h2>
                        <Tag v-if="form.id" value="Mode edit" severity="warn" />
                    </div>
                    <p class="mt-1 text-sm text-slate-500">Hubungkan company code dengan endpoint API payroll yang sesuai.</p>
                </div>
                <span class="hidden h-10 w-10 items-center justify-center rounded-xl bg-sky-400/10 text-sky-300 sm:flex">
                    <i class="pi pi-link" />
                </span>
            </div>

            <form class="mt-5 grid gap-4 lg:grid-cols-2" @submit.prevent="submit">
                <label class="block">
                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Payroll company code</span>
                    <InputText
                        id="payroll-company-code"
                        v-model="form.payroll_company_code"
                        placeholder="factory"
                        fluid
                        :invalid="Boolean(form.errors.payroll_company_code)"
                    />
                    <small v-if="form.errors.payroll_company_code" class="mt-1 block text-rose-300">
                        {{ form.errors.payroll_company_code }}
                    </small>
                </label>

                <label class="block">
                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Nama sumber</span>
                    <InputText
                        id="source-name"
                        v-model="form.display_name"
                        placeholder="Factory"
                        fluid
                        :invalid="Boolean(form.errors.display_name)"
                    />
                    <small v-if="form.errors.display_name" class="mt-1 block text-rose-300">
                        {{ form.errors.display_name }}
                    </small>
                </label>

                <label class="block lg:col-span-2">
                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">URL API payroll</span>
                    <InputText
                        id="source-url"
                        v-model="form.base_url"
                        type="url"
                        placeholder="http://127.0.0.1:8000"
                        fluid
                        :invalid="Boolean(form.errors.base_url)"
                    >
                        <template #prefix>
                            <i class="pi pi-globe text-slate-500" />
                        </template>
                    </InputText>
                    <small v-if="form.errors.base_url" class="mt-1 block text-rose-300">
                        {{ form.errors.base_url }}
                    </small>
                </label>

                <div class="flex items-center justify-between gap-4 rounded-xl border border-white/8 bg-white/[0.025] px-4 py-3 lg:col-span-2">
                    <div>
                        <p class="text-sm font-medium text-white">Mapping aktif</p>
                        <p class="mt-0.5 text-xs text-slate-500">Mapping aktif dapat dipakai untuk proses integrasi payroll.</p>
                        <small v-if="form.errors.is_active" class="mt-1 block text-rose-300">{{ form.errors.is_active }}</small>
                    </div>
                    <ToggleSwitch v-model="form.is_active" />
                </div>

                <div class="flex flex-wrap gap-2 lg:col-span-2">
                    <Button
                        type="submit"
                        :label="form.processing ? 'Menyimpan...' : (form.id ? 'Simpan perubahan' : 'Tambah mapping')"
                        :icon="form.id ? 'pi pi-check' : 'pi pi-plus'"
                        :loading="form.processing"
                        :disabled="form.processing"
                    />
                    <Button
                        v-if="form.id"
                        type="button"
                        label="Batal edit"
                        icon="pi pi-times"
                        severity="secondary"
                        outlined
                        @click="resetForm"
                    />
                </div>
            </form>
        </section>

        <Message v-if="form.errors.source" severity="error" :closable="false">
            {{ form.errors.source }}
        </Message>

        <section class="surface-panel overflow-hidden rounded-2xl">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/8 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="font-semibold text-white">Mapping tersimpan</h2>
                    <p class="mt-1 text-xs text-slate-500">Kelola endpoint berdasarkan company code.</p>
                </div>
                <Tag :value="`${sources.length} mapping`" severity="secondary" />
            </div>

            <DataTable :value="sources" data-key="id" striped-rows scrollable>
                <Column header="Company code" style="min-width: 11rem">
                    <template #body="{ data }">
                        <Tag :value="data.payroll_company_code" severity="warn" />
                    </template>
                </Column>
                <Column header="Nama" style="min-width: 11rem">
                    <template #body="{ data }">
                        <span class="font-semibold text-white">{{ data.display_name }}</span>
                    </template>
                </Column>
                <Column header="URL API" style="min-width: 18rem">
                    <template #body="{ data }">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-globe text-xs text-slate-600" />
                            <span class="break-all text-xs text-slate-400">{{ data.base_url }}</span>
                        </div>
                    </template>
                </Column>
                <Column header="User" style="min-width: 7rem">
                    <template #body="{ data }">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-users text-xs text-slate-600" />
                            <span class="text-slate-300">{{ data.user_count }}</span>
                        </div>
                    </template>
                </Column>
                <Column header="Status" style="min-width: 8rem">
                    <template #body="{ data }">
                        <Tag
                            :value="data.is_active ? 'Aktif' : 'Nonaktif'"
                            :severity="data.is_active ? 'success' : 'danger'"
                        />
                    </template>
                </Column>
                <Column header="Aksi" frozen align-frozen="right" style="min-width: 10rem">
                    <template #body="{ data }">
                        <div class="flex gap-1">
                            <Button label="Edit" icon="pi pi-pencil" severity="warn" text size="small" @click="edit(data)" />
                            <Button label="Hapus" icon="pi pi-trash" severity="danger" text size="small" @click="remove(data)" />
                        </div>
                    </template>
                </Column>

                <template #empty>
                    <div class="flex flex-col items-center px-6 py-14 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/5 text-slate-500">
                            <i class="pi pi-database text-xl" />
                        </span>
                        <p class="mt-4 text-sm font-semibold text-slate-200">Belum ada mapping payroll</p>
                        <p class="mt-1 text-xs text-slate-500">Tambahkan mapping pertama menggunakan formulir di atas.</p>
                    </div>
                </template>
            </DataTable>
        </section>
    </AppLayout>
</template>
