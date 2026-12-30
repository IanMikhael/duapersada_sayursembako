<script setup>
import Pagination from '@/Components/Pagination.vue';
import CustomDatePicker from '@/Components/CustomDatePicker.vue';
import CustomMultiSelectModal from '@/Components/CustomMultiSelectModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    logs: Object,
    users: Array,
    logNames: Array,
    filters: Object,
});

const logNamesSelected = ref(Array.isArray(props.filters.log_names) ? props.filters.log_names : []);
const eventsSelected = ref(Array.isArray(props.filters.events) ? props.filters.events : []);
const causerIdsSelected = ref(Array.isArray(props.filters.causer_ids) ? props.filters.causer_ids : []);
const date = ref(props.filters.date || '');

watch([logNamesSelected, eventsSelected, causerIdsSelected, date], () => {
    router.get(route('audit-logs.index'), {
        log_names: logNamesSelected.value.length ? logNamesSelected.value : undefined,
        events: eventsSelected.value.length ? eventsSelected.value : undefined,
        causer_ids: causerIdsSelected.value.length ? causerIdsSelected.value : undefined,
        date: date.value || undefined,
    }, { preserveState: true, replace: true });
}, { deep: true });

const eventBadge = (ev) => {
    if (ev === 'created') return { label: 'Tambah Data', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
    if (ev === 'updated') return { label: 'Ubah Data', cls: 'bg-amber-50 text-amber-700 border-amber-200' };
    if (ev === 'deleted') return { label: 'Hapus Data', cls: 'bg-red-50 text-red-700 border-red-200' };
    return { label: ev, cls: 'bg-slate-100 text-slate-700' };
};

const formatDate = (val) => {
    return new Date(val).toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
};

const formatProps = (obj) => {
    if (!obj || Object.keys(obj).length === 0) return '-';
    return Object.entries(obj)
        .map(([k, v]) => `${k}: ${typeof v === 'object' ? JSON.stringify(v) : v}`)
        .join(' | ');
};
</script>

<template>
    <Head title="Audit Trail" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-bold text-slate-800">Audit Trail & Riwayat Aktivitas</h2>
                <p class="text-xs text-slate-500">Rekam jejak otomatis seluruh perubahan harga, transaksi, barang rusak, dan akses user. Log bersifat permanen.</p>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
                <div class="bg-white p-4 rounded-2xl shadow-xs border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <CustomMultiSelectModal v-model="logNamesSelected" :options="logNames.map(m => ({ value: m, label: m }))" placeholder="Semua Modul Data" title="Pilih Modul Data" :show-search="false" />

                    <CustomMultiSelectModal v-model="eventsSelected" :options="[{ value: 'created', label: 'Tambah Data (Created)' }, { value: 'updated', label: 'Ubah Data (Updated)' }, { value: 'deleted', label: 'Hapus Data (Deleted)' }]" placeholder="Semua Jenis Aksi" title="Pilih Jenis Aksi" :show-search="false" />

                    <CustomMultiSelectModal v-model="causerIdsSelected" :options="users.map(u => ({ value: u.id, label: u.name, sublabel: '@' + u.username }))" placeholder="Semua User" title="Pilih User" search-placeholder="Cari nama atau username..." />

                    <CustomDatePicker v-model="date" placeholder="Pilih Tanggal" label="Tanggal Aktivitas" />

                    <button @click="logNamesSelected = []; eventsSelected = []; causerIdsSelected = []; date = ''" class="px-3 py-2 text-xs font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">
                        Reset Filter
                    </button>
                </div>

                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Waktu</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">User</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Modul & Aksi</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Nilai Lama</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Nilai Baru</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/70 align-top">
                                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ formatDate(log.created_at) }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800 whitespace-nowrap">
                                    {{ log.causer?.name || 'Sistem' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap space-y-1">
                                    <div class="font-semibold text-slate-800 text-xs">{{ log.log_name }} #{{ log.subject_id }}</div>
                                    <span :class="eventBadge(log.event).cls" class="inline-block px-2 py-0.5 rounded-full text-[11px] font-medium border">
                                        {{ eventBadge(log.event).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500 max-w-xs break-words font-mono bg-red-50/20">
                                    {{ formatProps(log.properties?.old) }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-800 max-w-xs break-words font-mono bg-emerald-50/20">
                                    {{ formatProps(log.properties?.attributes) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="logs" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
