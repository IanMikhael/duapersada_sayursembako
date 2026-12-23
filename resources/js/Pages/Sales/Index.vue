<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    sales: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    canViewProfit: { type: Boolean, default: false },
    isPembeli: { type: Boolean, default: false },
});

const search = ref(props.filters.search || '');
const date = ref(props.filters.date || '');
const paymentStatus = ref(props.filters.payment_status || '');
const paymentMethod = ref(props.filters.payment_method || '');

const formatRupiah = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');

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

const formatDateOnly = (val) => {
    if (!val) return '-';
    return new Date(val).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const methodLabel = (m) => ({
    cash: 'Cash',
    transfer: 'Transfer',
    credit: 'Tempo',
    kasbon: 'Kasbon',
}[m] || m);

const statusStyle = (st) => {
    if (st === 'paid') return { text: 'Lunas', cls: 'bg-emerald-50 text-emerald-700' };
    if (st === 'partial') return { text: 'Sebagian', cls: 'bg-amber-50 text-amber-700' };
    return { text: 'Belum Lunas', cls: 'bg-rose-50 text-rose-700' };
};

const pageSummary = computed(() => {
    const rows = props.sales.data || [];
    return {
        total: rows.reduce((s, r) => s + Number(r.total || 0), 0),
        remaining: rows.reduce((s, r) => s + Number(r.remaining_amount || 0), 0),
        profit: rows.reduce((s, r) => s + Number(r.total_profit || 0), 0),
    };
});

const applyFilters = () => {
    router.get(
        route('sales.index'),
        {
            search: search.value || undefined,
            date: date.value || undefined,
            payment_status: paymentStatus.value || undefined,
            payment_method: paymentMethod.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

let searchTimer = null;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

watch([date, paymentStatus, paymentMethod], applyFilters);

const hasActiveFilter = computed(() => !!(search.value || date.value || paymentStatus.value || paymentMethod.value));

const resetFilters = () => {
    search.value = '';
    date.value = '';
    paymentStatus.value = '';
    paymentMethod.value = '';
    applyFilters();
};

const deleteSale = (sale) => {
    if (confirm(`Hapus transaksi ${sale.invoice_no}?`)) {
        router.delete(route('sales.destroy', sale.id));
    }
};

// Modal Cicilan / Pelunasan
const showPaymentModal = ref(false);
const activeSale = ref(null);

const paymentForm = useForm({
    amount: 0,
    payment_method: 'cash',
    paid_at: new Date().toISOString().slice(0, 16),
    notes: '',
});

const openPaymentModal = (sale) => {
    activeSale.value = sale;
    paymentForm.reset();
    paymentForm.clearErrors();
    paymentForm.amount = Number(sale.remaining_amount || 0);
    paymentForm.payment_method = 'cash';
    paymentForm.paid_at = new Date().toISOString().slice(0, 16);
    paymentForm.notes = '';
    showPaymentModal.value = true;
};

const closePaymentModal = () => {
    showPaymentModal.value = false;
    activeSale.value = null;
};

const submitPayment = () => {
    if (!activeSale.value) return;
    paymentForm.post(route('sales.payments.store', activeSale.value.id), {
        preserveScroll: true,
        onSuccess: () => closePaymentModal(),
    });
};
</script>

<template>
    <Head title="Daftar Transaksi" />

    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Daftar Transaksi</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Pantau penjualan, status pembayaran, dan cicilan.</p>
                </div>
                <Link
                    v-if="!isPembeli"
                    :href="route('sales.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition"
                >
                    + Transaksi Baru
                </Link>
            </div>

            <!-- Ringkasan Singkat -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <div class="text-xs text-slate-500">Total Omzet</div>
                    <div class="text-xl font-bold text-slate-900 mt-1">{{ formatRupiah(pageSummary.total) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <div class="text-xs text-slate-500">Sisa Kasbon / Tempo</div>
                    <div class="text-xl font-bold text-amber-600 mt-1">{{ formatRupiah(pageSummary.remaining) }}</div>
                </div>
                <div v-if="canViewProfit" class="bg-white rounded-2xl border border-slate-200 p-5">
                    <div class="text-xs text-slate-500">Total Untung</div>
                    <div class="text-xl font-bold text-emerald-600 mt-1">{{ formatRupiah(pageSummary.profit) }}</div>
                </div>
            </div>

            <!-- Filter Simpel -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row flex-wrap gap-3">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari no. nota atau client..."
                    class="flex-1 min-w-[200px] rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                />
                <input
                    v-model="date"
                    type="date"
                    class="rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                />
                <select
                    v-model="paymentMethod"
                    class="rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">Semua Metode</option>
                    <option value="cash">Cash</option>
                    <option value="transfer">Transfer</option>
                    <option value="credit">Tempo</option>
                    <option value="kasbon">Kasbon</option>
                </select>
                <select
                    v-model="paymentStatus"
                    class="rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">Semua Status</option>
                    <option value="paid">Lunas</option>
                    <option value="partial">Sebagian</option>
                    <option value="unpaid">Belum Lunas</option>
                </select>
                <button
                    v-if="hasActiveFilter"
                    type="button"
                    @click="resetFilters"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium transition"
                >
                    Reset
                </button>
            </div>

            <!-- Tabel Transaksi Simpel & Rapi -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5 font-semibold">Nota &amp; Tanggal</th>
                                <th class="px-5 py-3.5 font-semibold">Client &amp; Barang</th>
                                <th class="px-5 py-3.5 font-semibold">Pembayaran</th>
                                <th class="px-5 py-3.5 font-semibold text-right">Total</th>
                                <th class="px-5 py-3.5 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="sale in sales.data" :key="sale.id" class="hover:bg-slate-50/70 transition align-top">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ sale.invoice_no }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ formatDate(sale.sold_at) }}</div>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-900">{{ sale.client?.name || 'Client Umum' }}</div>
                                    <div class="text-xs text-slate-500 mt-1 space-y-0.5">
                                        <div v-for="item in sale.items" :key="item.id">
                                            {{ item.item_name || item.product?.name }} ({{ Number(item.qty) }} {{ item.item_unit || item.product?.unit || 'pcs' }})
                                            <span v-if="item.is_custom" class="text-amber-700 font-medium">&bull; Custom</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold" :class="statusStyle(sale.payment_status).cls">
                                        {{ statusStyle(sale.payment_status).text }}
                                    </span>
                                    <div class="text-xs text-slate-500 mt-1">{{ methodLabel(sale.payment_method) }}</div>
                                    <div v-if="sale.due_date && sale.remaining_amount > 0" class="text-xs text-rose-600 mt-0.5">
                                        JT: {{ formatDateOnly(sale.due_date) }}
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <div class="font-bold text-slate-900">{{ formatRupiah(sale.total) }}</div>
                                    <div v-if="sale.remaining_amount > 0" class="text-xs font-medium text-amber-600 mt-0.5">
                                        Sisa: {{ formatRupiah(sale.remaining_amount) }}
                                    </div>
                                    <div v-else-if="canViewProfit" class="text-xs text-emerald-600 mt-0.5">
                                        Untung: {{ formatRupiah(sale.total_profit) }}
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            v-if="!isPembeli && sale.remaining_amount > 0"
                                            type="button"
                                            @click="openPaymentModal(sale)"
                                            class="px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold"
                                        >
                                            Bayar
                                        </button>
                                        <a
                                            :href="route('sales.pdf', sale.id)"
                                            target="_blank"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-medium"
                                        >
                                            PDF
                                        </a>
                                        <Link
                                            v-if="sale.can_edit"
                                            :href="route('sales.edit', sale.id)"
                                            class="px-2.5 py-1.5 rounded-lg text-sky-700 hover:bg-sky-50 text-xs font-medium"
                                        >
                                            Edit
                                        </Link>
                                        <button
                                            v-if="sale.can_delete"
                                            type="button"
                                            @click="deleteSale(sale)"
                                            class="px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-medium"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!sales.data.length">
                                <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500">
                                    Belum ada data transaksi.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="sales.links?.length > 3" class="flex flex-wrap justify-center gap-1.5">
                <Link
                    v-for="(link, idx) in sales.links"
                    :key="idx"
                    :href="link.url || '#'"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border"
                    :class="link.active ? 'bg-emerald-600 text-white border-emerald-600' : link.url ? 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' : 'bg-slate-50 text-slate-400 border-slate-200 pointer-events-none'"
                />
            </div>
        </div>

        <!-- Modal Cicilan / Pelunasan -->
        <div v-if="showPaymentModal && activeSale" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Catat Pembayaran</h3>
                        <p class="text-xs text-slate-500">{{ activeSale.invoice_no }} &bull; {{ activeSale.client?.name }}</p>
                    </div>
                    <button @click="closePaymentModal" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
                </div>

                <form @submit.prevent="submitPayment" class="p-5 space-y-4">
                    <div class="flex justify-between text-sm bg-slate-50 rounded-xl p-3 border border-slate-200">
                        <span class="text-slate-600">Sisa Tagihan</span>
                        <span class="font-bold text-amber-600">{{ formatRupiah(activeSale.remaining_amount) }}</span>
                    </div>

                    <div>
                        <div class="flex justify-between mb-1">
                            <label class="text-xs font-semibold text-slate-700">Nominal (Rp)</label>
                            <button type="button" @click="paymentForm.amount = activeSale.remaining_amount" class="text-xs font-semibold text-emerald-600 hover:underline">
                                Lunasi
                            </button>
                        </div>
                        <input type="number" min="1" :max="activeSale.remaining_amount" v-model="paymentForm.amount" required class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                        <InputError :message="paymentForm.errors.amount" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Metode</label>
                            <select v-model="paymentForm.payment_method" class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="cash">Cash</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                            <input type="datetime-local" v-model="paymentForm.paid_at" required class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan (Opsional)</label>
                        <input type="text" v-model="paymentForm.notes" class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closePaymentModal" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                        <button type="submit" :disabled="paymentForm.processing" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold disabled:opacity-50">
                            {{ paymentForm.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
