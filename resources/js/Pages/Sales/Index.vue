<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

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

const paymentMethodLabel = (m) => {
    const map = {
        cash: 'Cash',
        transfer: 'Transfer',
        credit: 'Credit / Tempo',
        kasbon: 'Kasbon',
    };
    return map[m] || m;
};

const paymentStatusBadge = (st) => {
    if (st === 'paid') return { text: 'LUNAS', cls: 'bg-emerald-100 text-emerald-800 border-emerald-200' };
    if (st === 'partial') return { text: 'SEBAGIAN / DP', cls: 'bg-amber-100 text-amber-800 border-amber-200' };
    return { text: 'BELUM LUNAS', cls: 'bg-red-100 text-red-700 border-red-200' };
};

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

const resetFilters = () => {
    search.value = '';
    date.value = '';
    paymentStatus.value = '';
    paymentMethod.value = '';
    applyFilters();
};

const deleteSale = (sale) => {
    if (confirm(`Yakin hapus transaksi ${sale.invoice_no}?`)) {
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
    <Head title="Daftar Transaksi Penjualan" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Daftar Transaksi</h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Pantau penjualan, status pembayaran (Cash, Transfer, Credit, Kasbon), dan catat cicilan / pelunasan.
                    </p>
                </div>
                <Link
                    v-if="!isPembeli"
                    :href="route('sales.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition"
                >
                    + Transaksi Baru
                </Link>
            </div>

            <!-- Filter Bar -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari no. nota / nama client..."
                    class="rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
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
                    <option value="cash">Cash / Tunai</option>
                    <option value="transfer">Transfer</option>
                    <option value="credit">Credit / Tempo</option>
                    <option value="kasbon">Kasbon</option>
                </select>
                <select
                    v-model="paymentStatus"
                    class="rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">Semua Status Bayar</option>
                    <option value="paid">Lunas</option>
                    <option value="partial">Sebagian / DP</option>
                    <option value="unpaid">Belum Lunas</option>
                </select>
                <button
                    type="button"
                    @click="resetFilters"
                    class="px-4 py-2 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-700"
                >
                    Reset Filter
                </button>
            </div>

            <!-- List Transaksi -->
            <div class="space-y-3">
                <div
                    v-for="sale in sales.data"
                    :key="sale.id"
                    class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4"
                >
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800">
                                    {{ sale.invoice_no }}
                                </span>
                                <span
                                    class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full border"
                                    :class="paymentStatusBadge(sale.payment_status).cls"
                                >
                                    {{ paymentStatusBadge(sale.payment_status).text }}
                                </span>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                    {{ paymentMethodLabel(sale.payment_method) }}
                                </span>
                                <span
                                    v-if="sale.due_date && sale.remaining_amount > 0"
                                    class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200"
                                >
                                    Jatuh Tempo: {{ formatDateOnly(sale.due_date) }}
                                </span>
                            </div>

                            <div class="text-base font-extrabold text-slate-900">
                                {{ sale.client?.name || 'Client Umum' }}
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ formatDate(sale.sold_at) }} WIB • Kasir: {{ sale.user?.name || '-' }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-end gap-5">
                            <div class="text-right">
                                <div class="text-[11px] uppercase font-bold text-slate-400">Total Tagihan</div>
                                <div class="text-lg font-extrabold text-slate-900">{{ formatRupiah(sale.total) }}</div>
                            </div>
                            <div v-if="sale.remaining_amount > 0" class="text-right">
                                <div class="text-[11px] uppercase font-bold text-amber-600">Sisa Tagihan</div>
                                <div class="text-lg font-extrabold text-amber-600">{{ formatRupiah(sale.remaining_amount) }}</div>
                                <div class="text-[11px] text-slate-500">Dibayar: {{ formatRupiah(sale.paid_amount) }}</div>
                            </div>
                            <div v-if="canViewProfit" class="text-right">
                                <div class="text-[11px] uppercase font-bold text-emerald-600">Untung</div>
                                <div class="text-lg font-extrabold text-emerald-600">{{ formatRupiah(sale.total_profit) }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Item -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                        <div class="flex flex-wrap gap-2">
                            <div
                                v-for="item in sale.items"
                                :key="item.id"
                                class="text-xs bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 flex items-center gap-1.5"
                            >
                                <span
                                    v-if="item.is_custom"
                                    class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800"
                                >
                                    Custom
                                </span>
                                <span class="font-bold text-slate-800">
                                    {{ item.item_name || item.product?.name || 'Barang' }}
                                </span>
                                <span class="text-slate-500">
                                    ({{ Number(item.qty) }} {{ item.item_unit || item.product?.unit || 'pcs' }})
                                </span>
                                <span class="font-semibold text-emerald-700">
                                    {{ formatRupiah(item.subtotal) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-100">
                        <div class="text-xs text-slate-500">
                            <span v-if="sale.payment_notes"><b>Catatan:</b> {{ sale.payment_notes }}</span>
                            <span v-if="sale.payments?.length" class="ml-2 text-emerald-700 font-semibold">
                                • {{ sale.payments.length }} riwayat pembayaran
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-if="!isPembeli && sale.remaining_amount > 0"
                                type="button"
                                @click="openPaymentModal(sale)"
                                class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition"
                            >
                                + Bayar / Cicil
                            </button>
                            <a
                                :href="route('sales.pdf', sale.id)"
                                target="_blank"
                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold"
                            >
                                Nota PDF
                            </a>
                            <Link
                                v-if="sale.can_edit"
                                :href="route('sales.edit', sale.id)"
                                class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold"
                            >
                                Edit
                            </Link>
                            <button
                                v-if="sale.can_delete"
                                type="button"
                                @click="deleteSale(sale)"
                                class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="!sales.data.length"
                    class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500"
                >
                    Belum ada data transaksi yang cocok dengan filter.
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="sales.links?.length > 3" class="flex flex-wrap justify-center gap-1.5 pt-2">
                <Link
                    v-for="(link, idx) in sales.links"
                    :key="idx"
                    :href="link.url || '#'"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold border transition"
                    :class="
                        link.active
                            ? 'bg-emerald-600 text-white border-emerald-600'
                            : link.url
                            ? 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'
                            : 'bg-slate-100 text-slate-400 border-slate-200 pointer-events-none'
                    "
                />
            </div>
        </div>

        <!-- Modal Catat Cicilan / Pelunasan -->
        <div
            v-if="showPaymentModal && activeSale"
            class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Catat Cicilan / Pelunasan</h3>
                        <p class="text-xs text-slate-500">{{ activeSale.invoice_no }} — {{ activeSale.client?.name }}</p>
                    </div>
                    <button @click="closePaymentModal" class="text-slate-400 hover:text-slate-600 font-bold text-lg">✕</button>
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-3 gap-3 text-center">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Total</div>
                            <div class="text-xs font-extrabold text-slate-800">{{ formatRupiah(activeSale.total) }}</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200">
                            <div class="text-[10px] font-bold uppercase text-emerald-600">Sudah Dibayar</div>
                            <div class="text-xs font-extrabold text-emerald-700">{{ formatRupiah(activeSale.paid_amount) }}</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200">
                            <div class="text-[10px] font-bold uppercase text-amber-600">Sisa</div>
                            <div class="text-xs font-extrabold text-amber-700">{{ formatRupiah(activeSale.remaining_amount) }}</div>
                        </div>
                    </div>

                    <form @submit.prevent="submitPayment" class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-xs font-bold text-slate-700">Nominal Pembayaran (Rp)</label>
                                <button
                                    type="button"
                                    @click="paymentForm.amount = activeSale.remaining_amount"
                                    class="text-[11px] font-bold text-emerald-600 hover:underline"
                                >
                                    Lunasi Semua
                                </button>
                            </div>
                            <input
                                type="number"
                                min="1"
                                :max="activeSale.remaining_amount"
                                v-model="paymentForm.amount"
                                required
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            />
                            <InputError :message="paymentForm.errors.amount" class="mt-1" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Metode</label>
                                <select
                                    v-model="paymentForm.payment_method"
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="cash">Cash / Tunai</option>
                                    <option value="transfer">Transfer</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Bayar</label>
                                <input
                                    type="datetime-local"
                                    v-model="paymentForm.paid_at"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                            <input
                                type="text"
                                v-model="paymentForm.notes"
                                placeholder="Misal: Cicilan ke-2 via BCA"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            />
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                @click="closePaymentModal"
                                class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="paymentForm.processing"
                                class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold disabled:opacity-50"
                            >
                                {{ paymentForm.processing ? 'Menyimpan...' : 'Simpan Pembayaran' }}
                            </button>
                        </div>
                    </form>

                    <!-- Riwayat Pembayaran -->
                    <div v-if="activeSale.payments?.length" class="border-t border-slate-200 pt-4 space-y-2">
                        <div class="text-xs font-extrabold text-slate-700 uppercase">Riwayat Pembayaran Sebelumnya</div>
                        <div class="max-h-36 overflow-y-auto space-y-1.5 pr-1">
                            <div
                                v-for="pay in activeSale.payments"
                                :key="pay.id"
                                class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-slate-50 border border-slate-200"
                            >
                                <div>
                                    <div class="font-bold text-slate-800">{{ formatRupiah(pay.amount) }} ({{ pay.payment_method }})</div>
                                    <div class="text-[11px] text-slate-500">{{ formatDate(pay.paid_at) }} • {{ pay.notes || '-' }}</div>
                                </div>
                                <span class="text-[11px] text-slate-400">{{ pay.user?.name || '' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
