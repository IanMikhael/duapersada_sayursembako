<script setup>
import CustomDatePicker from '@/Components/CustomDatePicker.vue';
import CustomMultiSelectModal from '@/Components/CustomMultiSelectModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    movements: { type: Object, required: true },
    products: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    summary: { type: Object, default: () => ({ total_in: 0, total_out: 0, total_adjust: 0 }) },
});

const productIds = ref(Array.isArray(props.filters.product_ids) ? props.filters.product_ids : []);
const types = ref(Array.isArray(props.filters.types) ? props.filters.types : []);
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');

const applyFilters = () => {
    router.get(
        route('stock-movements.index'),
        {
            product_ids: productIds.value.length ? productIds.value : undefined,
            types: types.value.length ? types.value : undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

watch([productIds, types, dateFrom, dateTo], applyFilters, { deep: true });

const hasActiveFilter = computed(() => !!(productIds.value.length || types.value.length || dateFrom.value || dateTo.value));

const resetFilters = () => {
    productIds.value = [];
    types.value = [];
    dateFrom.value = '';
    dateTo.value = '';
    applyFilters();
};

const formatDate = (val) => {
    if (!val) return '-';
    return new Date(val).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const typeBadge = (t) => {
    if (t === 'in') return { text: 'Masuk', cls: 'bg-emerald-50 text-emerald-700' };
    if (t === 'out') return { text: 'Keluar', cls: 'bg-rose-50 text-rose-700' };
    return { text: 'Penyesuaian', cls: 'bg-amber-50 text-amber-700' };
};
</script>

<template>
    <Head title="Laporan Stok" />

    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Laporan Stok</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Riwayat barang masuk, keluar, dan penyesuaian stok.</p>
                </div>
                <Link
                    :href="route('products.index')"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 transition"
                >
                    Ke Master Barang
                </Link>
            </div>

            <!-- Ringkasan Singkat -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <div class="text-xs text-slate-500">Total Masuk</div>
                    <div class="text-xl font-bold text-emerald-600 mt-1">+{{ Number(summary.total_in) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <div class="text-xs text-slate-500">Total Keluar</div>
                    <div class="text-xl font-bold text-rose-600 mt-1">-{{ Number(summary.total_out) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <div class="text-xs text-slate-500">Penyesuaian</div>
                    <div class="text-xl font-bold text-amber-600 mt-1">{{ summary.total_adjust }} kali</div>
                </div>
            </div>

            <!-- Filter Simpel -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row flex-wrap gap-3">
                <div class="w-full sm:flex-1 sm:min-w-[180px]"><CustomMultiSelectModal v-model="productIds" :options="products.map(p => ({ value: p.id, label: p.name, sublabel: 'Satuan: ' + p.unit }))" placeholder="Semua Barang" title="Pilih Barang" search-placeholder="Cari nama barang..." /></div>
                <div class="w-full sm:w-48"><CustomMultiSelectModal v-model="types" :options="[{ value: 'in', label: 'Masuk' }, { value: 'out', label: 'Keluar' }, { value: 'adjust', label: 'Penyesuaian' }]" placeholder="Semua Jenis" title="Pilih Jenis Pergerakan" :show-search="false" /></div>
                <div class="w-full sm:w-40"><CustomDatePicker v-model="dateFrom" placeholder="Dari Tanggal" label="Tanggal Awal" /></div>
                <div class="w-full sm:w-40"><CustomDatePicker v-model="dateTo" placeholder="Sampai Tanggal" label="Tanggal Akhir" /></div>
                <button
                    v-if="hasActiveFilter"
                    type="button"
                    @click="resetFilters"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium transition"
                >
                    Reset
                </button>
            </div>

            <!-- Tabel Simpel -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5 font-semibold">Waktu</th>
                                <th class="px-5 py-3.5 font-semibold">Barang</th>
                                <th class="px-5 py-3.5 font-semibold">Jenis</th>
                                <th class="px-5 py-3.5 font-semibold text-right">Qty</th>
                                <th class="px-5 py-3.5 font-semibold text-center">Stok</th>
                                <th class="px-5 py-3.5 font-semibold">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="m in movements.data" :key="m.id" class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-4 text-xs text-slate-500 whitespace-nowrap">{{ formatDate(m.created_at) }}</td>
                                <td class="px-5 py-4 font-semibold text-slate-900">{{ m.product?.name || '-' }}</td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold" :class="typeBadge(m.type).cls">
                                        {{ typeBadge(m.type).text }}
                                    </span>
                                </td>
                                <td
                                    class="px-5 py-4 text-right font-bold whitespace-nowrap"
                                    :class="m.type === 'in' ? 'text-emerald-600' : m.type === 'out' ? 'text-rose-600' : 'text-amber-600'"
                                >
                                    {{ m.type === 'in' ? '+' : m.type === 'out' ? '-' : '' }}{{ Number(m.qty) }} {{ m.product?.unit || '' }}
                                </td>
                                <td class="px-5 py-4 text-center text-xs text-slate-600 whitespace-nowrap font-mono">
                                    {{ Number(m.stock_before) }} &rarr; <b class="text-slate-900">{{ Number(m.stock_after) }}</b>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600">
                                    <div class="font-medium text-slate-800">{{ m.reference || 'Manual' }}</div>
                                    <div v-if="m.notes" class="text-slate-500 mt-0.5">{{ m.notes }}</div>
                                </td>
                            </tr>
                            <tr v-if="!movements.data.length">
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500">
                                    Belum ada riwayat pergerakan stok.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="movements.links?.length > 3" class="flex flex-wrap justify-center gap-1.5">
                <Link
                    v-for="(link, idx) in movements.links"
                    :key="idx"
                    :href="link.url || '#'"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border"
                    :class="link.active ? 'bg-emerald-600 text-white border-emerald-600' : link.url ? 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' : 'bg-slate-50 text-slate-400 border-slate-200 pointer-events-none'"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
