<script setup>
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import Avatar from "primevue/avatar";
import Button from "primevue/button";
import Checkbox from "primevue/checkbox";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import Dialog from "primevue/dialog";
import IconField from "primevue/iconfield";
import InputIcon from "primevue/inputicon";
import InputNumber from "primevue/inputnumber";
import InputText from "primevue/inputtext";
import Message from "primevue/message";
import Paginator from "primevue/paginator";
import Password from "primevue/password";
import Select from "primevue/select";
import Tag from "primevue/tag";
import ToggleSwitch from "primevue/toggleswitch";
import { useConfirm } from "primevue/useconfirm";
import { computed, reactive, ref } from "vue";
import AppLayout from "./AppLayout.vue";

const props = defineProps({
    users: { type: Object, required: true },
    companies: { type: Array, default: () => [] },
    dbCodes: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
});

const confirm = useConfirm();
const page = usePage();
const filters = reactive({
    search: props.filters.search || "",
    company: props.filters.company || "",
    db_code: props.filters.db_code || "",
    incomplete: Boolean(props.filters.incomplete),
    sort: props.filters.sort || "updated_at",
    direction: props.filters.direction || "desc",
});

const rows = computed(() => Number(props.users.per_page) || 15);
const first = computed(() => Math.max(0, (Number(props.users.current_page) - 1) * rows.value));
const activeFilterCount = computed(() => [
    filters.search.trim(),
    filters.company,
    filters.db_code,
    filters.incomplete,
].filter(Boolean).length);

const currentUserId = computed(() => Number(page.props.auth?.user?.id));
const userDialog = ref(false);
const editingUser = ref(null);

const baseRoleOptions = [
    { label: "Karyawan", value: 1 },
    { label: "Supervisor", value: 3 },
    { label: "Manager", value: 4 },
    { label: "Developer", value: 8 },
];
const roleOptions = computed(() => baseRoleOptions);
const languageOptions = [
    { label: "Indonesia", value: "Id" },
    { label: "English", value: "En" },
    { label: "中文", value: "Zh-CN" },
];
const outsourceOptions = [
    { label: "Karyawan OS", value: 1 },
    { label: "Karyawan Non OS", value: 0 },
];

function emptyUserForm() {
    return {
        name: "",
        email: "",
        password: "",
        password_confirmation: "",
        company_name: "",
        db_code: "",
        nip: null,
        role: 1,
        language: "Id",
        outsource: 0,
        is_active: true,
        must_change_password: true,
    };
}

const userForm = useForm(emptyUserForm());

function fillUserForm(values) {
    Object.assign(userForm, {
        ...emptyUserForm(),
        ...values,
        password: "",
        password_confirmation: "",
    });
    userForm.clearErrors();
}

function openCreateUser() {
    editingUser.value = null;
    fillUserForm({});
    userDialog.value = true;
}

function openEditUser(user) {
    editingUser.value = user;
    fillUserForm({
        name: user.name || "",
        email: user.email || "",
        company_name: user.company_name || "",
        db_code: user.db_code || "",
        nip: user.nip ?? null,
        role: Number(user.role) || 1,
        language: user.language || "Id",
        outsource: Number(user.outsource) || 0,
        is_active: Boolean(user.is_active),
        must_change_password: Boolean(user.must_change_password),
    });
    userDialog.value = true;
}

function submitUser() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            userDialog.value = false;
            fillUserForm({});
        },
    };

    if (editingUser.value) {
        userForm.put(`/users/${editingUser.value.id}`, options);

        return;
    }

    userForm.post("/users", options);
}

const sortDescription = computed(() => {
    if (filters.sort === "updated_at") {
        return "Urutkan dengan mengklik judul kolom";
    }

    return `Urutan ${filters.direction === "asc" ? "naik" : "turun"} aktif`;
});

function applyFilters() {
    router.get("/users", filters, {
        preserveState: true,
        replace: true,
    });
}

function resetFilters() {
    Object.assign(filters, {
        search: "",
        company: "",
        db_code: "",
        incomplete: false,
        sort: "updated_at",
        direction: "desc",
    });
    router.get("/users", {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function changeSort(event) {
    Object.assign(filters, {
        sort: event.sortField || "updated_at",
        direction: event.sortOrder === 1 ? "asc" : "desc",
    });

    router.get("/users", filters, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function changePage(event) {
    router.get("/users", {
        ...filters,
        page: event.page + 1,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function removeUser(user) {
    confirm.require({
        header: "Hapus pengguna",
        message: `Hapus ${user.name}? Tindakan ini tidak dapat dibatalkan.`,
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
        accept: () => router.delete(`/users/${user.id}`, { preserveScroll: true }),
    });
}

function initials(name) {
    return String(name || "User")
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join("")
        .toUpperCase();
}
</script>

<template>
    <Head title="Users" />
    <AppLayout title="Users">
        <Message v-if="page.props.flash?.success" severity="success" :closable="false">
            {{ page.props.flash.success }}
        </Message>

        <section class="surface-panel rounded-2xl p-5 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-semibold text-white">Direktori pengguna</h2>
                        <Tag v-if="activeFilterCount" :value="`${activeFilterCount} filter aktif`" severity="warn" />
                    </div>
                    <p class="mt-1 text-sm text-slate-500">Cari berdasarkan identitas, company, DB code, atau kelengkapan profil.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="flex items-center gap-2 text-xs text-slate-500">
                        <i class="pi pi-database text-amber-300" />
                        {{ users.total }} pengguna terdaftar
                    </span>
                    <Button label="Tambah User" icon="pi pi-user-plus" @click="openCreateUser" />
                </div>
            </div>

            <form class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-[minmax(240px,1fr)_200px_190px_auto_auto_auto] xl:items-end" @submit.prevent="applyFilters">
                <label class="block">
                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Pencarian</span>
                    <IconField>
                        <InputIcon class="pi pi-search" />
                        <InputText
                            v-model="filters.search"
                            type="search"
                            placeholder="Nama, email, atau NIP"
                            fluid
                        />
                    </IconField>
                </label>

                <label class="block">
                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Company</span>
                    <Select
                        v-model="filters.company"
                        :options="companies"
                        placeholder="Semua company"
                        show-clear
                        filter
                        filter-placeholder="Cari company"
                        fluid
                    />
                </label>

                <label class="block">
                    <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">DB code</span>
                    <Select
                        v-model="filters.db_code"
                        :options="dbCodes"
                        placeholder="Semua DB code"
                        show-clear
                        filter
                        filter-placeholder="Cari DB code"
                        fluid
                    />
                </label>

                <label class="flex h-[42px] items-center gap-3 rounded-lg border border-white/8 bg-white/[0.025] px-3">
                    <Checkbox v-model="filters.incomplete" binary input-id="incomplete-filter" />
                    <span class="whitespace-nowrap text-sm text-slate-300">Profil belum lengkap</span>
                </label>

                <Button type="submit" label="Terapkan filter" icon="pi pi-filter" />
                <Button
                    type="button"
                    label="Reset"
                    icon="pi pi-refresh"
                    severity="secondary"
                    outlined
                    :disabled="!activeFilterCount"
                    @click="resetFilters"
                />
            </form>
        </section>

        <section class="surface-panel overflow-hidden rounded-2xl">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/8 px-5 py-4 sm:px-6">
                <div class="flex items-center gap-2">
                    <h2 class="font-semibold text-white">Daftar pengguna</h2>
                    <Tag :value="`${users.total} total`" severity="secondary" />
                </div>
                <span class="flex items-center gap-2 text-xs text-slate-500">
                    <i class="pi pi-sort-alt text-amber-300" />
                    {{ sortDescription }}
                </span>
            </div>

            <DataTable
                :value="users.data"
                data-key="id"
                sort-mode="single"
                :sort-field="filters.sort"
                :sort-order="filters.direction === 'asc' ? 1 : -1"
                lazy
                striped-rows
                scrollable
                @sort="changeSort"
            >
                <Column field="name" header="Nama" sortable style="min-width: 14rem">
                    <template #body="{ data }">
                        <div class="flex items-center gap-3">
                            <Avatar
                                :label="initials(data.name)"
                                shape="circle"
                                class="!bg-amber-400/10 !text-xs !font-bold !text-amber-200"
                            />
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-white">{{ data.name }}</p>
                            </div>
                        </div>
                    </template>
                </Column>
                <Column field="email" header="Email" sortable style="min-width: 14rem">
                    <template #body="{ data }">
                        <span :class="data.email ? 'text-slate-300' : 'text-slate-500'">
                            {{ data.email || "Belum diisi" }}
                        </span>
                    </template>
                </Column>
                <Column field="nip" header="NIP" sortable style="min-width: 8rem">
                    <template #body="{ data }">
                        <span class="font-mono text-xs text-slate-300">{{ data.nip }}</span>
                    </template>
                </Column>
                <Column field="company_name" header="Company" sortable style="min-width: 10rem">
                    <template #body="{ data }">
                        <div class="flex items-center gap-2">
                            <i v-if="!data.company_name" class="pi pi-exclamation-circle text-xs text-amber-300" />
                            <span :class="data.company_name ? 'text-slate-300' : 'text-slate-500'">
                                {{ data.company_name || "Belum diisi" }}
                            </span>
                        </div>
                    </template>
                </Column>
                <Column field="db_code" header="DB code" sortable style="min-width: 8rem">
                    <template #body="{ data }">
                        <Tag :value="data.db_code" severity="secondary" />
                    </template>
                </Column>
                <Column field="role" header="Role" sortable style="min-width: 6rem">
                    <template #body="{ data }">
                        <span class="text-slate-300">{{ data.role }}</span>
                    </template>
                </Column>
                <Column field="outsource" header="Tipe" sortable style="min-width: 7rem">
                    <template #body="{ data }">
                        <Tag
                            :value="Number(data.outsource) === 1 ? 'OS' : 'Non OS'"
                            :severity="Number(data.outsource) === 1 ? 'warn' : 'secondary'"
                        />
                    </template>
                </Column>
                <Column header="Aksi" frozen align-frozen="right" style="min-width: 11rem">
                    <template #body="{ data }">
                        <div class="flex items-center gap-1">
                            <Button
                                label="Edit"
                                icon="pi pi-pencil"
                                severity="secondary"
                                text
                                size="small"
                                @click="openEditUser(data)"
                            />
                            <Button
                                label="Hapus"
                                icon="pi pi-trash"
                                severity="danger"
                                text
                                size="small"
                                :disabled="data.id === currentUserId"
                                @click="removeUser(data)"
                            />
                        </div>
                    </template>
                </Column>

                <template #empty>
                    <div class="flex flex-col items-center px-6 py-14 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/5 text-slate-500">
                            <i class="pi pi-search text-xl" />
                        </span>
                        <p class="mt-4 text-sm font-semibold text-slate-200">Tidak ada pengguna ditemukan</p>
                        <p class="mt-1 max-w-sm text-xs leading-5 text-slate-500">
                            Coba gunakan kata kunci lain atau reset filter untuk melihat seluruh pengguna.
                        </p>
                        <Button label="Reset filter" icon="pi pi-refresh" text size="small" class="mt-3" @click="resetFilters" />
                    </div>
                </template>
            </DataTable>

            <div class="flex flex-col gap-4 border-t border-white/8 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-300">{{ users.from || 0 }}–{{ users.to || 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-300">{{ users.total }}</span>
                    pengguna
                </p>
                <Paginator
                    :first="first"
                    :rows="rows"
                    :total-records="users.total"
                    template="FirstPageLink PrevPageLink CurrentPageReport NextPageLink LastPageLink"
                    current-page-report-template="{currentPage} dari {totalPages}"
                    @page="changePage"
                />
            </div>
        </section>

        <Dialog
            v-model:visible="userDialog"
            modal
            :header="editingUser ? 'Edit User' : 'Tambah User'"
            :style="{ width: 'min(94vw, 760px)' }"
        >
            <form class="grid gap-4 pt-2 sm:grid-cols-2" @submit.prevent="submitUser">
                <Message v-if="Object.keys(userForm.errors).length" severity="error" :closable="false" class="sm:col-span-2">
                    Periksa kembali data user yang ditandai.
                </Message>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Nama lengkap</span>
                    <InputText v-model="userForm.name" required fluid :invalid="Boolean(userForm.errors.name)" />
                    <small v-if="userForm.errors.name" class="text-rose-400">{{ userForm.errors.name }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Email</span>
                    <InputText v-model="userForm.email" type="email" required fluid :invalid="Boolean(userForm.errors.email)" />
                    <small v-if="userForm.errors.email" class="text-rose-400">{{ userForm.errors.email }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Company</span>
                    <InputText v-model="userForm.company_name" fluid :invalid="Boolean(userForm.errors.company_name)" />
                    <small v-if="userForm.errors.company_name" class="text-rose-400">{{ userForm.errors.company_name }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">DB code</span>
                    <Select
                        v-model="userForm.db_code"
                        :options="dbCodes"
                        placeholder="Pilih DB code"
                        required
                        filter
                        filter-placeholder="Cari DB code"
                        fluid
                        :invalid="Boolean(userForm.errors.db_code)"
                    />
                    <small v-if="userForm.errors.db_code" class="text-rose-400">{{ userForm.errors.db_code }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">NIP</span>
                    <InputNumber v-model="userForm.nip" :min="1" :use-grouping="false" required fluid :invalid="Boolean(userForm.errors.nip)" />
                    <small v-if="userForm.errors.nip" class="text-rose-400">{{ userForm.errors.nip }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Role</span>
                    <Select v-model="userForm.role" :options="roleOptions" option-label="label" option-value="value" fluid />
                    <small v-if="userForm.errors.role" class="text-rose-400">{{ userForm.errors.role }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Bahasa</span>
                    <Select v-model="userForm.language" :options="languageOptions" option-label="label" option-value="value" fluid />
                    <small v-if="userForm.errors.language" class="text-rose-400">{{ userForm.errors.language }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tipe karyawan</span>
                    <Select v-model="userForm.outsource" :options="outsourceOptions" option-label="label" option-value="value" fluid />
                    <small v-if="userForm.errors.outsource" class="text-rose-400">{{ userForm.errors.outsource }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                        Password {{ editingUser ? "(kosongkan jika tidak diubah)" : "" }}
                    </span>
                    <Password v-model="userForm.password" toggle-mask :feedback="false" :required="!editingUser" fluid :invalid="Boolean(userForm.errors.password)" />
                    <small v-if="userForm.errors.password" class="text-rose-400">{{ userForm.errors.password }}</small>
                </label>

                <label class="grid gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Konfirmasi password</span>
                    <Password v-model="userForm.password_confirmation" toggle-mask :feedback="false" :required="!editingUser" fluid />
                </label>

                <label class="flex items-center justify-between gap-3 rounded-xl border border-white/8 bg-white/[0.025] px-4 py-3">
                    <span>
                        <span class="block text-sm font-semibold text-slate-200">Akun aktif</span>
                        <span class="mt-0.5 block text-xs text-slate-500">User dapat digunakan untuk login.</span>
                    </span>
                    <ToggleSwitch v-model="userForm.is_active" />
                </label>

                <label class="flex items-center justify-between gap-3 rounded-xl border border-white/8 bg-white/[0.025] px-4 py-3">
                    <span>
                        <span class="block text-sm font-semibold text-slate-200">Wajib ganti password</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Minta user mengganti password setelah login.</span>
                    </span>
                    <ToggleSwitch v-model="userForm.must_change_password" />
                </label>

                <small v-if="userForm.errors.is_active" class="text-rose-400 sm:col-span-2">{{ userForm.errors.is_active }}</small>
                <small v-if="userForm.errors.must_change_password" class="text-rose-400 sm:col-span-2">{{ userForm.errors.must_change_password }}</small>

                <div class="flex justify-end gap-2 border-t border-white/8 pt-4 sm:col-span-2">
                    <Button type="button" label="Batal" severity="secondary" text :disabled="userForm.processing" @click="userDialog = false" />
                    <Button
                        type="submit"
                        :label="editingUser ? 'Simpan Perubahan' : 'Buat User'"
                        :icon="editingUser ? 'pi pi-check' : 'pi pi-user-plus'"
                        :loading="userForm.processing"
                    />
                </div>
            </form>
        </Dialog>
    </AppLayout>
</template>
