<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    users: Object,
    roles: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');
const showModal = ref(false);
const editingUser = ref(null);

watch(search, (value) => {
    router.get(route('users.index'), { search: value }, { preserveState: true, replace: true });
});

const form = useForm({
    name: '',
    username: '',
    password: '',
    role: 'Staf',
    is_active: true,
});

const openCreate = () => {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.role = 'Staf';
    form.is_active = true;
    showModal.value = true;
};

const openEdit = (user) => {
    editingUser.value = user;
    form.clearErrors();
    form.name = user.name;
    form.username = user.username;
    form.password = '';
    form.role = user.roles[0]?.name || 'Staf';
    form.is_active = Boolean(user.is_active);
    showModal.value = true;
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
</script>

<template>
    <Head title="Kelola User" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Kelola User & Hak Akses</h2>
                    <p class="text-xs text-slate-500">Gunakan username pendek tanpa spasi agar mudah diingat staf & client.</p>
                </div>
                <button @click="openCreate" class="inline-flex justify-center items-center px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 shadow-xs">
                    + Tambah User
                </button>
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

                <div class="bg-white p-4 rounded-xl shadow-xs border border-slate-200/80">
                    <input v-model="search" type="text" placeholder="Cari nama atau username..." class="w-full sm:w-80 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                </div>

                <div class="bg-white rounded-xl shadow-xs border border-slate-200/80 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama Lengkap</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Username Login</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Role</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="user in users.data" :key="user.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ user.name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-700 bg-slate-50/50">{{ user.username }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-sky-50 text-sky-700 border border-sky-200/60">
                                        {{ user.roles[0]?.name || '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="user.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'" class="px-2.5 py-0.5 rounded-full text-xs font-medium">
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button @click="openEdit(user)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 hover:border-emerald-600 text-xs font-bold transition active:scale-95 shadow-xs"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>Ubah</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-lg font-bold text-slate-800">
                    {{ editingUser ? 'Ubah Data User' : 'Tambah User Baru' }}
                </h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Nama Lengkap / Toko Client</label>
                        <input v-model="form.name" type="text" required placeholder="Contoh: Warung Bu Siti" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Username (Tanpa Spasi)</label>
                        <input v-model="form.username" type="text" required placeholder="Contoh: busiti" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        <p class="text-[11px] text-slate-400 mt-1">Hanya huruf kecil, angka, atau garis bawah (_).</p>
                        <p v-if="form.errors.username" class="text-xs text-red-600 mt-1">{{ form.errors.username }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">
                            Password {{ editingUser ? '(Kosongkan jika tidak diubah)' : '(Minimal 6 karakter)' }}
                        </label>
                        <input v-model="form.password" type="password" :required="!editingUser" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Role</label>
                        <select v-model="form.role" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                            <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="is_active" v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                        <label for="is_active" class="text-sm text-slate-700">Akun Aktif</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 disabled:opacity-50 font-medium">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
