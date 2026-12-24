<script setup>
import CustomDatePicker from '@/Components/CustomDatePicker.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    filters: Object,
    periodLabel: String,
    summary: Object,
    clientTransactions: Array,
    priceChanges: Array,
});

const period = ref(props.filters.period || 'today');
const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');
const clientFilter = ref('');
const detailModalTx = ref(null);

const filteredTransactions = computed(() => {
    if (!clientFilter.value) return props.clientTransactions || [];
    const q = clientFilter.value.toLowerCase();
    return (props.clientTransactions || []).filter(tx =>
        tx.client_name.toLowerCase().includes(q) || tx.invoice_no.toLowerCase().includes(q)
    );
});

const selectPeriod = (p) => {
    period.value = p;
    router.get(route('reports.index'), {
        period: p,
        start_date: startDate.value,
        end_date: endDate.value,
    }, { preserveState: true, replace: true });
};

const applyCustomRange = () => {
    period.value = 'custom';
    router.get(route('reports.index'), {
        period: 'custom',
        start_date: startDate.value,
        end_date: endDate.value,
    }, { preserveState: true, replace: true });
};

const exportUrl = (type) => {
    const params = new URLSearchParams({
        period: period.value,
        start_date: startDate.value,
        end_date: endDate.value,
    }).toString();
    return route(type === 'pdf' ? 'reports.export.pdf' : 'reports.export.excel') + '?' + params;
};

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};
</script>

<template>
    <Head title="Laporan Keuangan" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Laporan Keuangan & Transaksi Per Client</h2>
                    <p class="text-xs text-slate-500">Periode Aktif: <b>{{ periodLabel }}</b> (Untung bersih belum dikurangi biaya operasional).</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a :href="exportUrl('pdf')" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl shadow-xs">
                        Export PDF
                    </a>
                    <a :href="exportUrl('excel')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs">
                        Export Excel
                    </a>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Filter Periode -->
                <div class="bg-white p-4 rounded-2xl shadow-xs border border-slate-200/80 space-y-3">
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="btn in [
                                { id: 'today', label: 'Hari Ini' },
                                { id: 'week', label: 'Minggu Ini (Senin)' },
                                { id: 'month', label: 'Bulan Ini' },
                                { id: 'year', label: 'Tahun Ini' },
                            ]"
                            :key="btn.id"
                            @click="selectPeriod(btn.id)"
                            :class="period === btn.id ? 'bg-emerald-600 text-white font-semibold' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-3.5 py-2 rounded-xl text-xs transition"
                        >
                            {{ btn.label }}
                        </button>
                    </div>

                    <div class="flex flex-wrap items-end gap-3 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500">Dari Tanggal</label>
                            <div class="mt-1 w-40 sm:w-44"><CustomDatePicker v-model="startDate" placeholder="Dari Tanggal" label="Pilih Tanggal Awal" /></div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500">Sampai Tanggal</label>
                            <div class="mt-1 w-40 sm:w-44"><CustomDatePicker v-model="endDate" placeholder="Sampai Tanggal" label="Pilih Tanggal Akhir" /></div>
                        </div>
                        <button @click="applyCustomRange" class="px-4 py-2 bg-slate-800 text-white text-xs font-semibold rounded-xl hover:bg-slate-700">
                            Terapkan Rentang
                        </button>
                    </div>
                </div>

                <!-- 5 Kartu Ringkasan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                        <div class="text-xs text-slate-500">Omzet Penjualan</div>
                        <div class="text-lg font-extrabold text-slate-900 mt-1">{{ formatRupiah(summary.omzet) }}</div>
                    </div>
                    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                        <div class="text-xs text-slate-500">Total Modal</div>
                        <div class="text-lg font-bold text-slate-700 mt-1">{{ formatRupiah(summary.total_cost) }}</div>
                    </div>
                    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                        <div class="text-xs text-slate-500">Untung Penjualan</div>
                        <div class="text-lg font-bold text-sky-700 mt-1">{{ formatRupiah(summary.gross_profit) }}</div>
                    </div>
                    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                        <div class="text-xs text-slate-500">Nilai Barang Rusak</div>
                        <div class="text-lg font-bold text-red-600 mt-1">- {{ formatRupiah(summary.waste_loss) }}</div>
                    </div>
                    <div class="bg-emerald-600 p-4 rounded-2xl text-white shadow-sm">
                        <div class="text-xs text-emerald-100">Untung Bersih</div>
                        <div class="text-xl font-extrabold mt-1">{{ formatRupiah(summary.net_profit) }}</div>
                    </div>
                </div>

                <!-- Rincian Transaksi Per Client -->
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-slate-800 text-sm">Rincian Transaksi Per Client</h3>
                            <p class="text-xs text-slate-400">Klik <b>Lihat Detail</b> untuk membuka pop-up daftar barang yang dibeli/diinputkan.</p>
                        </div>
                        <input
                            v-model="clientFilter"
                            type="text"
                            placeholder="Filter nama client / no. nota..."
                            class="w-full sm:w-64 rounded-xl border-slate-300 text-xs"
                        />
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Tanggal Dilakukan</th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-600">Client & No. Nota</th>
                                    <th class="px-4 py-3 text-center font-semibold text-slate-600">Jumlah Item</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-600">Omzet</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-600">Modal</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-600">Untung</th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-600">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-if="filteredTransactions.length === 0">
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-400">Tidak ada transaksi pada periode ini.</td>
                                </tr>

                                <tr v-for="tx in filteredTransactions" :key="tx.id" class="hover:bg-slate-50/70 transition">
                                    <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                                        {{ tx.sold_at_formatted }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900">{{ tx.client_name }}</div>
                                        <div class="font-mono text-[11px] text-emerald-700">{{ tx.invoice_no }} • Kasir: {{ tx.cashier_name }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                            {{ tx.items.length }} barang
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900 whitespace-nowrap">
                                        {{ formatRupiah(tx.omzet) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-slate-600 whitespace-nowrap">
                                        {{ formatRupiah(tx.modal) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold whitespace-nowrap" :class="tx.profit < 0 ? 'text-red-600' : 'text-emerald-600'">
                                        {{ formatRupiah(tx.profit) }}
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="detailModalTx = tx"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 transition"
                                        >
                                            Lihat Detail
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Riwayat Perubahan Harga -->
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-x-auto">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h3 class="font-bold text-slate-800 text-sm">Riwayat Perubahan Harga Modal & Jual</h3>
                    </div>
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Waktu</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Barang</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Harga Modal Baru</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Harga Jual Baru</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Diubah Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="priceChanges.length === 0">
                                <td colspan="5" class="px-4 py-6 text-center text-slate-400">Tidak ada perubahan harga pada periode ini.</td>
                            </tr>
                            <tr v-for="pc in priceChanges" :key="pc.id">
                                <td class="px-4 py-3 text-xs text-slate-500">{{ new Date(pc.created_at).toLocaleString('id-ID') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ pc.product?.name || '-' }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ formatRupiah(pc.cost_price) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ formatRupiah(pc.sell_price) }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ pc.user?.name || 'Sistem' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Pop-up Detail Barang yang Dibeli Client -->
        <div
            v-if="detailModalTx"
            @click.self="detailModalTx = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto"
        >
            <div class="bg-white rounded-2xl max-w-3xl w-full p-5 sm:p-6 space-y-5 shadow-2xl border border-slate-200 my-auto">
                <!-- Header Modal -->
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-xs font-bold">
                                {{ detailModalTx.invoice_no }}
                            </span>
                            <span class="text-xs text-slate-400">• {{ detailModalTx.sold_at_formatted }}</span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 mt-1.5">
                            Detail Belanja: {{ detailModalTx.client_name }}
                        </h3>
                        <p class="text-xs text-slate-500">
                            Diinput oleh: <b>{{ detailModalTx.cashier_name }}</b>
                            <span v-if="detailModalTx.client_phone"> • Telp/WA: {{ detailModalTx.client_phone }}</span>
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="detailModalTx = null"
                        class="w-8 h-8 rounded-xl bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800 flex items-center justify-center shrink-0 transition"
                    >
                        ✕
                    </button>
                </div>

                <!-- Tabel Rincian Item -->
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50">
                            <tr class="text-slate-600">
                                <th class="py-3 px-3 text-left font-bold">No</th>
                                <th class="py-3 px-3 text-left font-bold">Nama Barang</th>
                                <th class="py-3 px-3 text-left font-bold">Kategori</th>
                                <th class="py-3 px-3 text-right font-bold">Qty</th>
                                <th class="py-3 px-3 text-right font-bold">Harga Modal</th>
                                <th class="py-3 px-3 text-right font-bold">Harga Jual</th>
                                <th class="py-3 px-3 text-right font-bold">Subtotal</th>
                                <th class="py-3 px-3 text-right font-bold">Untung</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="(item, idx) in detailModalTx.items" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3 text-slate-400">{{ idx + 1 }}</td>
                                <td class="py-2.5 px-3 font-semibold text-slate-800">{{ item.product_name }}</td>
                                <td class="py-2.5 px-3 text-slate-500">{{ item.category_name }}</td>
                                <td class="py-2.5 px-3 text-right font-medium whitespace-nowrap">{{ item.qty }} {{ item.unit }}</td>
                                <td class="py-2.5 px-3 text-right text-slate-500 whitespace-nowrap">{{ formatRupiah(item.cost_price) }}</td>
                                <td class="py-2.5 px-3 text-right text-slate-700 whitespace-nowrap">{{ formatRupiah(item.sell_price) }}</td>
                                <td class="py-2.5 px-3 text-right font-bold text-slate-900 whitespace-nowrap">{{ formatRupiah(item.subtotal) }}</td>
                                <td class="py-2.5 px-3 text-right font-bold whitespace-nowrap" :class="item.profit < 0 ? 'text-red-600' : 'text-emerald-600'">
                                    {{ formatRupiah(item.profit) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Ringkasan Total Nota -->
                <div class="grid grid-cols-3 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200/80">
                    <div>
                        <div class="text-[11px] text-slate-500">Total Omzet Nota</div>
                        <div class="text-base font-extrabold text-slate-900 mt-0.5">{{ formatRupiah(detailModalTx.omzet) }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-500">Total Modal Nota</div>
                        <div class="text-base font-bold text-slate-700 mt-0.5">{{ formatRupiah(detailModalTx.modal) }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] text-slate-500">Untung Nota</div>
                        <div class="text-base font-extrabold mt-0.5" :class="detailModalTx.profit < 0 ? 'text-red-600' : 'text-emerald-600'">
                            {{ formatRupiah(detailModalTx.profit) }}
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="button"
                        @click="detailModalTx = null"
                        class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold rounded-xl transition"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
