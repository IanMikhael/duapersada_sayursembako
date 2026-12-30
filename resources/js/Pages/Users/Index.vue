<script setup>
import Pagination from '@/Components/Pagination.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    users: Object,
    roles: Array,
    roleList: Array,
    pageOptions: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');
const showModal = ref(false);
const showRoleModal = ref(false);
const editingUser = ref(null);

const applySearch = () => {
    router.get(route('users.index'), { search: search.value }, { preserveState: true, replace: true });
};

const resetSearch = () => {
    search.value = '';
    applySearch();
};

const groupedPages = computed(() => {
    const groups = {};
    (props.pageOptions || []).forEach((item) => {
        if (!groups[item.group]) groups[item.group] = [];
        groups[item.group].push(item);
    });
    return groups;
});

const isEditingSuperAdmin = computed(() => {
    return editingUser.value && (editingUser.value.username === 'IT.DuaPersada' || editingUser.value.roles?.[0]?.name === 'Super Admin');
});

const form = useForm({
    name: '',
    username: '',
    password: '',
    role: props.roles?.[0] || 'Staf',
    is_active: true,
    allowed_pages: ['dashboard', 'sales.create', 'sales.index'],
});

const roleForm = useForm({
    name: '',
});

const openCreate = () => {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.role = props.roles?.includes('Staf') ? 'Staf' : (props.roles?.[0] || '');
    form.is_active = true;
    form.allowed_pages = ['dashboard', 'sales.create', 'sales.index'];
    showModal.value = true;
};

const openEdit = (user) => {
    editingUser.value = user;
    form.clearErrors();
    form.name = user.name;
    form.username = user.username;
    form.password = '';
    form.role = user.roles?.[0]?.name || (props.roles?.[0] || '');
    form.is_active = Boolean(user.is_active);
    form.allowed_pages = Array.isArray(user.allowed_pages) ? [...user.allowed_pages] : [];
    showModal.value = true;
};

const selectAllPages = () => {
    form.allowed_pages = (props.pageOptions || []).map((p) => p.key);
};

const clearAllPages = () => {
    form.allowed_pages = [];
};

const pageCountLabel = (user) => {
    if (user.username === 'IT.DuaPersada' || user.roles?.[0]?.name === 'Super Admin') {
        return 'Semua Akses + Kelola User';
    }
    if (user.roles?.[0]?.name === 'Pembeli') {
        return 'Khusus Customer / Pesanan';
    }
    const count = Array.isArray(user.allowed_pages) ? user.allowed_pages.length : 0;
    return `${count} Halaman`;
};

const submit = () => {
    if (editingUser.value) {
        form.put(route('users.update', editingUser.value.id), {
            onSuccess: () => { showModal.value = false; },
        });
    } else {
        form.post(route('users.store'), {
            onSuccess: () => { showModal.value = false; },
        });
    }
};

const submitRole = () => {
    roleForm.post(route('roles.store'), {
        preserveScroll: true,
        onSuccess: () => {
            roleForm.reset();
        },
    });
};

const deleteRole = (role) => {
    if (confirm(`Hapus role "${role.name}"?`)) {
        router.delete(route('roles.destroy', role.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Kelola User" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Kelola User & Hak Akses</h2>
                    <p class="text-xs text-slate-500">Hanya Super Admin (<strong>IT.DuaPersada</strong>) yang dapat menambah user, role, dan mengatur akses halaman.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button @click="showRoleModal = true" class="inline-flex justify-center items-center px-4 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-medium rounded-xl hover:bg-slate-50 shadow-xs">
                        Kelola Role
                    </button>
                    <button @click="openCreate" class="inline-flex justify-center items-center px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 shadow-xs">
                        + Tambah User
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
                <div v-if="$page.props.flash?.success" class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm">
                    {{ $page.props.flash.success }}
                </div>
                <div v-if="$page.props.flash?.error" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
                    {{ $page.props.flash.error }}
                </div>

                <form @submit.prevent="applySearch" class="bg-white p-4 rounded-xl shadow-xs border border-slate-200/80 flex flex-wrap items-center gap-2">
                    <input v-model="search" type="text" placeholder="Cari nama atau username..." class="w-full sm:w-80 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-xs">Cari</button>
                    <button v-if="search || props.filters.search" type="button" @click="resetSearch" class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 rounded-xl hover:bg-slate-100">Reset</button>
                </form>

                <div class="bg-white rounded-xl shadow-xs border border-slate-200/80 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama Lengkap</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Username Login</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Role</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Akses Halaman</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="user in users.data" :key="user.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ user.name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-700 bg-slate-50/50">{{ user.username }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="user.username === 'IT.DuaPersada' || user.roles?.[0]?.name === 'Super Admin'
                                            ? 'bg-purple-50 text-purple-700 border-purple-200'
                                            : 'bg-sky-50 text-sky-700 border-sky-200/60'"
                                        class="px-2.5 py-0.5 rounded-full text-xs font-medium border"
                                    >
                                        {{ user.roles?.[0]?.name || '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <span :class="user.username === 'IT.DuaPersada' ? 'text-purple-700 font-semibold' : 'text-slate-600'">
                                        {{ pageCountLabel(user) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="user.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'" class="px-2.5 py-0.5 rounded-full text-xs font-medium">
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button @click="openEdit(user)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 hover:border-emerald-600 text-xs font-bold transition active:scale-95 shadow-xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                        Ubah
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="users" />
            </div>
        </div>

        <!-- Modal Tambah/Ubah User -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 space-y-4 shadow-xl max-h-[92vh] overflow-y-auto">
                <h3 class="text-lg font-bold text-slate-800">
                    {{ editingUser ? `Ubah User: ${editingUser.name}` : 'Tambah User Baru' }}
                </h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Nama Lengkap / Toko Client</label>
                            <input v-model="form.name" type="text" required placeholder="Contoh: Hendy" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                            <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Username (Tanpa Spasi)</label>
                            <input v-model="form.username" :disabled="isEditingSuperAdmin" type="text" required placeholder="Contoh: hendy" class="mt-1 w-full rounded-xl border-slate-300 text-sm disabled:bg-slate-100" />
                            <p class="text-[11px] text-slate-400 mt-1">Huruf, angka, titik (.), strip (-), atau underscore (_).</p>
                            <p v-if="form.errors.username" class="text-xs text-red-600 mt-1">{{ form.errors.username }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">
                                Password {{ editingUser ? '(Kosongkan jika tidak diubah)' : '(Min. 6 karakter)' }}
                            </label>
                            <input v-model="form.password" type="password" :required="!editingUser" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                            <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                        </div>

                        <div v-if="!isEditingSuperAdmin">
                            <label class="block text-sm font-medium text-slate-700">Role</label>
                            <select v-model="form.role" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                                <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="!isEditingSuperAdmin && form.role === 'Pembeli'" class="p-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-xs">
                        Role <strong>Pembeli</strong> (Customer) hanya digunakan untuk dipilih pada pesanan dan melihat nota miliknya sendiri. Tidak perlu mencentang halaman operasional.
                    </div>

                    <div v-if="!isEditingSuperAdmin && form.role !== 'Pembeli'" class="space-y-3 pt-1">
                        <div class="flex items-center justify-between">
                            <label class="block text-sm font-semibold text-slate-800">Checklist Akses Halaman</label>
                            <div class="flex gap-2">
                                <button type="button" @click="selectAllPages" class="text-xs font-medium text-emerald-600 hover:underline">Pilih Semua</button>
                                <span class="text-slate-300">|</span>
                                <button type="button" @click="clearAllPages" class="text-xs font-medium text-slate-500 hover:underline">Kosongkan</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div v-for="(items, groupName) in groupedPages" :key="groupName" class="border border-slate-200 rounded-xl p-3 bg-slate-50/60 space-y-2">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ groupName }}</div>
                                <label v-for="page in items" :key="page.key" class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input type="checkbox" :value="page.key" v-model="form.allowed_pages" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                                    <span>{{ page.label }}</span>
                                </label>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400">Catatan: Menu <strong>Kelola User</strong> selalu terkunci khusus untuk Super Admin (<strong>IT.DuaPersada</strong>).</p>
                    </div>

                    <div v-if="!isEditingSuperAdmin" class="flex items-center gap-2 pt-1">
                        <input id="is_active" v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                        <label for="is_active" class="text-sm text-slate-700">Akun Aktif</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 disabled:opacity-50 font-medium">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Kelola Role Dinamis -->
        <div v-if="showRoleModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Kelola Role</h3>
                    <button @click="showRoleModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <form @submit.prevent="submitRole" class="flex gap-2">
                    <div class="flex-1">
                        <input
                            v-model="roleForm.name"
                            type="text"
                            required
                            placeholder="Nama role baru (mis: Kasir, Kurir)..."
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                        <p v-if="roleForm.errors.name" class="text-xs text-red-600 mt-1">{{ roleForm.errors.name }}</p>
                    </div>
                    <button type="submit" :disabled="roleForm.processing" class="px-4 py-2 h-fit bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 disabled:opacity-50">
                        Tambah
                    </button>
                </form>

                <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden max-h-64 overflow-y-auto">
                    <div v-for="r in roleList" :key="r.id" class="flex items-center justify-between px-3 py-2.5 text-sm bg-white">
                        <div>
                            <span class="font-medium text-slate-800">{{ r.name }}</span>
                            <span class="ml-2 text-xs text-slate-400">({{ r.users_count }} user)</span>
                        </div>
                        <button
                            v-if="r.name !== 'Pembeli' && r.users_count === 0"
                            type="button"
                            @click="deleteRole(r)"
                            class="text-xs font-medium text-red-600 hover:text-red-700 px-2 py-1 rounded-lg hover:bg-red-50"
                        >
                            Hapus
                        </button>
                        <span v-else-if="r.name === 'Pembeli'" class="text-[11px] text-slate-400">Sistem</span>
                        <span v-else class="text-[11px] text-slate-400">Dipakai</span>
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="button" @click="showRoleModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Tutup</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
