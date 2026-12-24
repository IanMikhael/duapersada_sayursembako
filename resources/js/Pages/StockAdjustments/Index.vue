<script setup>
import CustomSelectModal from '@/Components/CustomSelectModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    products: { type: Array, default: () => [] },
    recentAdjustments: { type: Array, default: () => [] },
});

const form = useForm({
    product_id: '',
    type: 'set', // 'add' | 'subtract' | 'set'
    qty: 0,
    notes: '',
});

const productOptions = computed(() =>
    props.products.map((p) => ({
        value: p.id,
        label: p.name,
        sublabel: `Satuan: ${p.unit} • Stok saat ini: ${Number(p.stock)}`,
    }))
);

const selectedProduct = computed(() =>
    props.products.find((p) => String(p.id) === String(form.product_id))
);

const previewAfter = computed(() => {
    if (!selectedProduct.value) return null;
    const before = Number(selectedProduct.value.stock) || 0;
    const qty = Number(form.qty) || 0;
    if (form.type === 'add') return before + qty;
    if (form.type === 'subtract') return Math.max(0, before - qty);
    return qty;
});

const submit = () => {
    if (!form.product_id) return;
    form.post(route('stock-adjustments.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('qty', 'notes');
        },
    });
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
    if (t === 'in') return { text: 'Masuk', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
    if (t === 'out') return { text: 'Keluar', cls: 'bg-rose-50 text-rose-700 border-rose-200' };
    return { text: 'Penyesuaian', cls: 'bg-amber-50 text-amber-700 border-amber-200' };
};
</script>

<template>
    <Head title="Penyesuaian Stok" />

    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6 pb-safe">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Penyesuaian Stok</h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Lakukan stock opname, tambah stok masuk manual, atau koreksi pengurangan stok.
                    </p>
                </div>
                <Link
                    :href="route('stock-movements.index')"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 transition"
                >
                    Lihat Laporan Stok
                </Link>
            </div>

            <!-- Form Penyesuaian -->
            <form
                @submit.prevent="submit"
                class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5 shadow-xs"
            >
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Pilih Barang -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Pilih Barang *
                        </label>
                        <CustomSelectModal
                            v-model="form.product_id"
                            :options="productOptions"
                            placeholder="-- Pilih Barang --"
                            title="Pilih Barang untuk Disesuaikan"
                            search-placeholder="Cari nama barang..."
                        />
                        <p v-if="form.errors.product_id" class="text-xs text-rose-600 mt-1">
                            {{ form.errors.product_id }}
                        </p>
                    </div>

                    <!-- Pilih Metode Penyesuaian -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Jenis Penyesuaian *
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                @click="form.type = 'set'"
                                class="py-2.5 px-2 rounded-xl border text-xs font-bold transition"
                                :class="
                                    form.type === 'set'
                                        ? 'bg-amber-500 text-white border-amber-500 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'
                                "
                            >
                                Opname (Set)
                            </button>
                            <button
                                type="button"
                                @click="form.type = 'add'"
                                class="py-2.5 px-2 rounded-xl border text-xs font-bold transition"
                                :class="
                                    form.type === 'add'
                                        ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'
                                "
                            >
                                + Tambah
                            </button>
                            <button
                                type="button"
                                @click="form.type = 'subtract'"
                                class="py-2.5 px-2 rounded-xl border text-xs font-bold transition"
                                :class="
                                    form.type === 'subtract'
                                        ? 'bg-rose-600 text-white border-rose-600 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'
                                "
                            >
                                - Kurangi
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Jumlah & Catatan -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            {{
                                form.type === 'set'
                                    ? 'Stok Fisik Sebenarnya *'
                                    : form.type === 'add'
                                    ? 'Jumlah Penambahan *'
                                    : 'Jumlah Pengurangan *'
                            }}
                        </label>
                        <input
                            v-model="form.qty"
                            type="number"
                            step="any"
                            min="0"
                            required
                            class="w-full rounded-xl border-slate-300 text-sm font-semibold focus:border-emerald-500 focus:ring-emerald-500"
                        />
                        <p v-if="form.errors.qty" class="text-xs text-rose-600 mt-1">{{ form.errors.qty }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Catatan (Opsional)
                        </label>
                        <input
                            v-model="form.notes"
                            type="text"
                            placeholder="Misal: Selisih hitungan gudang, restok pasar, dll."
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                </div>

                <!-- Preview Perubahan Stok -->
                <div
                    v-if="selectedProduct"
                    class="rounded-xl bg-slate-50 border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <div class="text-sm text-slate-700">
                        <span class="font-bold text-slate-900">{{ selectedProduct.name }}</span>
                        <span class="text-slate-500"> ({{ selectedProduct.unit }})</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm font-bold">
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600">
                            Sebelum: {{ Number(selectedProduct.stock) }}
                        </span>
                        <span class="text-slate-400">→</span>
                        <span
                            class="px-2.5 py-1 rounded-lg border"
                            :class="
                                form.type === 'add'
                                    ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                                    : form.type === 'subtract'
                                    ? 'bg-rose-50 border-rose-200 text-rose-700'
                                    : 'bg-amber-50 border-amber-200 text-amber-700'
                            "
                        >
                            Sesudah: {{ previewAfter }}
                        </span>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing || !form.product_id"
                        class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-bold shadow-sm transition active:scale-95"
                    >
                        Simpan Penyesuaian
                    </button>
                </div>
            </form>

            <!-- Riwayat Penyesuaian Terbaru -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Penyesuaian Terbaru</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Menampilkan 20 pergerakan stok manual terakhir.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Waktu</th>
                                <th class="px-4 py-3 font-semibold">Barang</th>
                                <th class="px-4 py-3 font-semibold">Jenis</th>
                                <th class="px-4 py-3 font-semibold text-right">Qty</th>
                                <th class="px-4 py-3 font-semibold text-right">Stok</th>
                                <th class="px-4 py-3 font-semibold">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="m in recentAdjustments" :key="m.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ formatDate(m.created_at) }}
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">
                                    {{ m.product?.name || '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span
                                        class="inline-flex px-2 py-0.5 rounded-lg border text-[11px] font-bold"
                                        :class="typeBadge(m.type).cls"
                                    >
                                        {{ typeBadge(m.type).text }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-800 whitespace-nowrap">
                                    {{ Number(m.qty) }}
                                </td>
                                <td class="px-4 py-3 text-right text-xs text-slate-600 whitespace-nowrap">
                                    {{ Number(m.stock_before) }} → <b class="text-slate-900">{{ Number(m.stock_after) }}</b>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">
                                    {{ m.notes || '-' }}
                                </td>
                            </tr>
                            <tr v-if="!recentAdjustments.length">
                                <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-400">
                                    Belum ada riwayat penyesuaian stok manual.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
