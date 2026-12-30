<script setup>
import Pagination from '@/Components/Pagination.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    clients: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const showModal = ref(false);
const editingClient = ref(null);

const applySearch = () => {
    router.get(route('clients.index'), { search: search.value }, { preserveState: true, replace: true });
};

const resetSearch = () => {
    search.value = '';
    applySearch();
};

const form = useForm({
    name: '',
    phone: '',
    address: '',
    is_active: true,
    create_account: true,
    username: '',
    password: '',
});

const openCreate = () => {
    editingClient.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.create_account = true;
    showModal.value = true;
};

const openEdit = (client) => {
    editingClient.value = client;
    form.clearErrors();
    form.name = client.name;
    form.phone = client.phone || '';
    form.address = client.address || '';
    form.is_active = Boolean(client.is_active);
    form.create_account = Boolean(client.user_id);
    form.username = client.user?.username || '';
    form.password = '';
    showModal.value = true;
};

const submit = () => {
    if (editingClient.value) {
        form.put(route('clients.update', editingClient.value.id), {
            onSuccess: () => { showModal.value = false; },
        });
    } else {
        form.post(route('clients.store'), {
            onSuccess: () => { showModal.value = false; },
        });
    }
};
</script>

<template>
    <Head title="Daftar Client" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Daftar Client / Pembeli</h2>
                    <p class="text-xs text-slate-500">Semua client tersimpan dinamis. Aktifkan akun login agar client bisa memantau nota belanjanya sendiri.</p>
                </div>
                <button @click="openCreate" class="inline-flex justify-center items-center px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 shadow-xs">
                    + Tambah Client Baru
                </button>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
                <div v-if="$page.props.flash?.success" class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm">
                    {{ $page.props.flash.success }}
                </div>

                <form @submit.prevent="applySearch" class="bg-white p-4 rounded-2xl shadow-xs border border-slate-200/80 flex flex-wrap items-center gap-2">
                    <input v-model="search" type="text" placeholder="Cari nama warung / client atau nomor HP..." class="w-full sm:w-80 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-xs">Cari</button>
                    <button v-if="search || props.filters.search" type="button" @click="resetSearch" class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 rounded-xl hover:bg-slate-100">Reset</button>
                </form>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="client in clients.data" :key="client.id" class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold text-slate-800 text-base">{{ client.name }}</h3>
                                <span :class="client.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'" class="px-2.5 py-0.5 rounded-full text-xs font-medium shrink-0">
                                    {{ client.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">📞 {{ client.phone || 'Belum ada nomor HP' }}</p>
                            <p class="text-xs text-slate-500">📍 {{ client.address || 'Belum ada alamat' }}</p>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <div>
                                <span v-if="client.user" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 font-medium">
                                    🔑 Username: <b>{{ client.user.username }}</b>
                                </span>
                                <span v-else class="text-slate-400 italic">Belum punya akun login</span>
                            </div>
                            <button
                                type="button"
                                @click="openEdit(client)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 hover:border-emerald-600 text-xs font-bold transition active:scale-95 shrink-0"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                </svg>
                                Ubah
                            </button>
                        </div>
                    </div>
                </div>

                <Pagination :paginator="clients" />
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                <h3 class="text-lg font-bold text-slate-800">
                    {{ editingClient ? 'Ubah Data Client' : 'Tambah Client Baru' }}
                </h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Nama Client / Toko / Warung</label>
                        <input v-model="form.name" type="text" required placeholder="Contoh: Warung Makan Padang Jaya" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">No. HP / WhatsApp</label>
                        <input v-model="form.phone" type="text" placeholder="Contoh: 08123456789" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Alamat Singkat</label>
                        <textarea v-model="form.address" rows="2" placeholder="Contoh: Pasar Baru Blok A" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <div class="flex items-center gap-2">
                            <input id="create_acc" v-model="form.create_account" :disabled="editingClient && editingClient.user_id" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                            <label for="create_acc" class="text-sm font-medium text-slate-700">
                                {{ editingClient?.user_id ? 'Akun Login Client Aktif' : 'Buatkan Username Login untuk Client' }}
                            </label>
                        </div>

                        <div v-if="form.create_account || editingClient?.user_id" class="space-y-3 pt-1">
                            <div>
                                <label class="block text-xs font-medium text-slate-600">Username Pendek (Tanpa Spasi)</label>
                                <input v-model="form.username" type="text" required placeholder="Contoh: padangjaya" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                                <p v-if="form.errors.username" class="text-xs text-red-600 mt-1">{{ form.errors.username }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600">
                                    Password {{ editingClient?.user_id ? '(Kosongkan jika tetap)' : '(Minimal 6 karakter)' }}
                                </label>
                                <input v-model="form.password" type="password" :required="!editingClient?.user_id && form.create_account" placeholder="Contoh: 123456" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                                <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="editingClient" class="flex items-center gap-2">
                        <input id="client_active" v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                        <label for="client_active" class="text-sm text-slate-700">Client Aktif</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 font-medium">
                            Simpan Client
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
