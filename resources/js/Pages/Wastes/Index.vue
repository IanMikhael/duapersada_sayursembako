<script setup>
import Pagination from '@/Components/Pagination.vue';
import CustomDatePicker from '@/Components/CustomDatePicker.vue';
import CustomDateTimePicker from '@/Components/CustomDateTimePicker.vue';
import CustomSelectModal from '@/Components/CustomSelectModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';

const props = defineProps({
    wastes: Object,
    products: Array,
    filters: Object,
    canViewCost: Boolean,
    defaultDate: String,
});

const search = ref(props.filters.search || '');
const date = ref(props.filters.date || '');
const showModal = ref(false);

const applyFilters = () => {
    router.get(route('wastes.index'), {
        search: search.value,
        date: date.value,
    }, { preserveState: true, replace: true });
};

watch(date, applyFilters);

const form = useForm({
    product_id: '',
    qty: 1,
    cost_price: 0,
    note: '',
    wasted_at: props.defaultDate,
});

const selectedProduct = computed(() => props.products.find(p => p.id === Number(form.product_id)));

const onProductChange = () => {
    if (selectedProduct.value && props.canViewCost) {
        form.cost_price = selectedProduct.value.cost_price;
    }
};

const estimatedLoss = computed(() => {
    return Math.round((Number(form.cost_price) || 0) * (Number(form.qty) || 0));
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (val) => {
    return new Date(val).toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
    });
};

const openCreate = () => {
    form.reset();
    form.clearErrors();
    form.wasted_at = props.defaultDate;
    form.qty = 1;
    showModal.value = true;
};

const submit = () => {
    form.post(route('wastes.store'), {
        onSuccess: () => { showModal.value = false; },
    });
};

const deleteWaste = (item) => {
    if (confirm('Hapus catatan barang rusak ini?')) {
        router.delete(route('wastes.destroy', item.id));
    }
};
</script>

<template>
    <Head title="Barang Rusak" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Catat Barang Rusak / Susut</h2>
                    <p class="text-xs text-slate-500">Sayur layu, busuk, atau kemasan rusak dicatat di sini dan otomatis mengurangi untung bersih.</p>
                </div>
                <button @click="openCreate" class="inline-flex justify-center items-center px-4 py-2.5 bg-amber-600 text-white text-sm font-semibold rounded-xl hover:bg-amber-700 shadow-xs">
                    + Catat Barang Rusak
                </button>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
                <div v-if="$page.props.flash?.success" class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm">
                    {{ $page.props.flash.success }}
                </div>

                <div class="bg-white p-4 rounded-2xl shadow-xs border border-slate-200/80 flex flex-col sm:flex-row gap-3">
                    <form @submit.prevent="applyFilters" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <input v-model="search" type="text" placeholder="Cari nama barang atau catatan..." class="w-full sm:w-80 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-xs shrink-0">Cari</button>
                    </form>
                    <div class="w-full sm:w-48"><CustomDatePicker v-model="date" placeholder="Semua Tanggal" label="Filter Tanggal Rusak/Susut" /></div>
                    <button v-if="search || date" @click="search = ''; date = ''" class="text-xs text-slate-500 hover:text-slate-800 px-2">Reset</button>
                </div>

                <div v-if="wastes.data.length === 0" class="bg-white p-10 rounded-2xl border border-slate-200/80 text-center space-y-2">
                    <p class="text-slate-600 font-medium">Belum ada catatan barang rusak.</p>
                    <p class="text-xs text-slate-400">Semoga semua sayur dan sembako laku terjual segar!</p>
                </div>

                <div v-else class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Waktu</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama Barang</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Jumlah Rusak</th>
                                <th v-if="canViewCost" class="px-4 py-3 text-right font-semibold text-slate-600">Harga Modal</th>
                                <th v-if="canViewCost" class="px-4 py-3 text-right font-semibold text-slate-600">Nilai Kerugian</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Catatan</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Dicatat Oleh</th>
                                <th v-if="canViewCost" class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="w in wastes.data" :key="w.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ formatDate(w.wasted_at) }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ w.product?.name }}</td>
                                <td class="px-4 py-3 text-right font-medium text-slate-800 whitespace-nowrap">{{ w.qty }} {{ w.product?.unit }}</td>
                                <td v-if="canViewCost" class="px-4 py-3 text-right text-slate-600 whitespace-nowrap">{{ formatRupiah(w.cost_price) }}</td>
                                <td v-if="canViewCost" class="px-4 py-3 text-right font-bold text-red-600 whitespace-nowrap">{{ formatRupiah(w.total) }}</td>
                                <td class="px-4 py-3 text-slate-600 text-xs max-w-xs">{{ w.note || '-' }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ w.user?.name || '-' }}</td>
                                <td v-if="canViewCost" class="px-4 py-3 text-right">
                                    <button @click="deleteWaste(w)" class="text-red-600 hover:text-red-800 font-medium text-xs">Hapus</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="wastes" />
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-lg font-bold text-slate-800">Input Barang Rusak</h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Tanggal & Jam</label>
                        <div class="mt-1"><CustomDateTimePicker v-model="form.wasted_at" label="Tanggal & Jam Rusak/Susut" /></div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Pilih Barang</label>
                        <div class="mt-1"><CustomSelectModal v-model="form.product_id" :options="products.map(p => ({ value: p.id, label: p.name, sublabel: 'Satuan: ' + p.unit }))" placeholder="-- Pilih Sayur / Sembako --" title="Pilih Barang Rusak / Susut" search-placeholder="Cari nama barang..." @change="onProductChange" /></div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">
                                Jumlah Rusak {{ selectedProduct ? `(${selectedProduct.unit})` : '' }}
                            </label>
                            <input v-model.number="form.qty" type="number" step="0.001" min="0.001" required class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div v-if="canViewCost">
                            <label class="block text-sm font-medium text-slate-700">Harga Modal (Rp)</label>
                            <input v-model.number="form.cost_price" type="number" min="0" required class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div v-if="canViewCost" class="p-3 rounded-xl bg-red-50 border border-red-200/70 flex justify-between items-center text-sm">
                        <span class="text-red-800 font-medium">Estimasi Nilai Kerugian:</span>
                        <span class="font-bold text-red-700">{{ formatRupiah(estimatedLoss) }}</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Catatan Penyebab (Opsional)</label>
                        <textarea v-model="form.note" rows="2" placeholder="Contoh: Layu karena cuaca panas / kemasan sobek" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-amber-600 text-white rounded-xl hover:bg-amber-700 font-semibold disabled:opacity-50">
                            Simpan Catatan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
