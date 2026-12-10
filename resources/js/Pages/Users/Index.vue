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
    email: '',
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
    form.email = user.email;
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
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Kelola User & Hak Akses</h2>
                <button @click="openCreate" class="inline-flex justify-center items-center px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700">
                    + Tambah User
                </button>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
                <div v-if="$page.props.flash?.success" class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg text-sm">
                    {{ $page.props.flash.success }}
                </div>
                <div v-if="$page.props.flash?.error" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                    {{ $page.props.flash.error }}
                </div>

                <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
                    <input v-model="search" type="text" placeholder="Cari nama atau email user..." class="w-full sm:w-80 rounded-lg border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Nama</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Email</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Role</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="user in users.data" :key="user.id" class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-gray-900">{{ user.name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ user.email }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">
                                        {{ user.roles[0]?.name || '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="user.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'" class="px-2.5 py-0.5 rounded-full text-xs font-medium">
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button @click="openEdit(user)" class="text-emerald-600 hover:text-emerald-800 font-medium">
                                        Ubah
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-lg font-semibold text-gray-900">
                    {{ editingUser ? 'Ubah Data User' : 'Tambah User Baru' }}
                </h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                        <input v-model="form.name" type="text" required class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Email</label>
                        <input v-model="form.email" type="email" required class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                        <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            Password {{ editingUser ? '(Kosongkan jika tidak diubah)' : '' }}
                        </label>
                        <input v-model="form.password" type="password" :required="!editingUser" class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                        <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Role</label>
                        <select v-model="form.role" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                            <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="is_active" v-model="form.is_active" type="checkbox" class="rounded border-gray-300 text-emerald-600" />
                        <label for="is_active" class="text-sm text-gray-700">Akun Aktif</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 disabled:opacity-50">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
